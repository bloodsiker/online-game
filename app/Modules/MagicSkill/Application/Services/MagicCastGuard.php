<?php

declare(strict_types=1);

namespace App\Modules\MagicSkill\Application\Services;

use App\Modules\Battle\Application\Services\Combat\HitCalculator;
use App\Modules\MagicSkill\Application\DTOs\CastAttemptResult;
use App\Modules\MagicSkill\Infrastructure\Persistence\Models\MagicSkill;
use App\Modules\Player\Application\Services\FatigueService;
use App\Modules\Player\Application\Services\PlayerRestrictionService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use Illuminate\Support\Facades\DB;

/**
 * Единая точка списания маны + установки кулдауна для обоих путей применения
 * заклинания (боевой каст и внебоевой баф/хил) — под блокировкой строки
 * player → player_magic_skills, чтобы два параллельных запроса не списали ману дважды
 * и не обошли кулдаун одновременно (см. спеку, раздел «Общий механизм каста»).
 */
class MagicCastGuard
{
    public function tryConsume(Player $player, MagicSkill $skill, int $magicSkillLevel = 0, bool $waiveManaCost = false): CastAttemptResult
    {
        return DB::transaction(function () use ($player, $skill, $magicSkillLevel, $waiveManaCost): CastAttemptResult {
            // Combat already holds player before its pivot. Use the same order outside battle.
            $freshPlayer = Player::whereKey($player->id)->lockForUpdate()->first();
            $pivot = DB::table('player_magic_skills')
                ->where('player_id', $player->id)
                ->where('magic_skill_id', $skill->id)
                ->lockForUpdate()
                ->first();

            if ($pivot === null) {
                return CastAttemptResult::failure(__('Заклинание не изучено'));
            }

            if ($pivot->cooldown_end_at !== null && now()->lt($pivot->cooldown_end_at)) {
                $remaining = (int) now()->diffInSeconds($pivot->cooldown_end_at, false);

                return CastAttemptResult::failure(sprintf(__('Перезарядка ещё %d сек.'), $remaining));
            }

            // Безмолвие запрещает любое колдовство — и в бою, и вне его; ни мана, ни перезарядка не тратятся.
            if ($freshPlayer !== null && ($silenceLeft = app(PlayerRestrictionService::class)->silenceSecondsLeft($freshPlayer)) !== null) {
                return CastAttemptResult::failure(sprintf(__('Вы под эффектом «Безмолвие» и не можете колдовать (ещё %d сек.)'), $silenceLeft));
            }

            if ($freshPlayer !== null && ($sleepMessage = app(FatigueService::class)->sleepMessage($freshPlayer)) !== null) {
                return CastAttemptResult::failure($sleepMessage);
            }

            // «Колдовство» снижает стоимость маны той же кривой, что усиливает урон/хил (см. MagicHitCalculator::magicPower) — симметрично оружейному навыку.
            $manaCost = $waiveManaCost ? 0 : (int) ceil($skill->mana_cost / HitCalculator::weaponSkillMultiplier($magicSkillLevel));

            if ($freshPlayer === null || $freshPlayer->mp_now < $manaCost) {
                return CastAttemptResult::failure(sprintf(__('Недостаточно маны, требуется %s'), $manaCost));
            }

            $freshPlayer->mp_now -= $manaCost;
            $freshPlayer->save();
            // Переносим и HP/MP, и отсчёт регенерации как «уже сохранённые»: иначе при следующем сохранении
            // $player накопленный реген начислился бы второй раз.
            $synced = ['mp_now', 'last_regen_at', 'regen_hp_start', 'regen_mp_start'];
            if ($player->isClean('hp_now')) {
                $synced[] = 'hp_now';
            }
            $synced = array_values(array_filter($synced, static fn (string $attribute): bool => array_key_exists($attribute, $freshPlayer->getAttributes())));
            foreach ($synced as $attribute) {
                $player->setAttribute($attribute, $freshPlayer->getAttribute($attribute));
            }
            $player->syncOriginalAttributes($synced);

            $cooldownEndAt = $skill->cooldown > 0 ? now()->addSeconds($skill->cooldown) : null;

            DB::table('player_magic_skills')
                ->where('player_id', $player->id)
                ->where('magic_skill_id', $skill->id)
                ->update(['cooldown_end_at' => $cooldownEndAt]);

            return CastAttemptResult::success();
        }, attempts: 3);
    }
}
