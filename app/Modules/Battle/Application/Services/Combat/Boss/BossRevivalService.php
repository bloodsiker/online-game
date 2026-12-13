<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat\Boss;

use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Domain\Enums\BossMechanicType;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Monster\Infrastructure\Persistence\Models\BossMechanic;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterActiveEffect;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;

/**
 * Воскрешение босса (механика revive): сразу в момент смерти, независимо от того, остались ли
 * в бою соратники, призванные миньоны или урны. Счётчик воскрешений хранится на спавне
 * (monster_on_locations.revives_used), поэтому не сбрасывается новым боем.
 */
final class BossRevivalService
{
    /** @return bool true — босс воскрес, смерть обрабатывать не нужно */
    public function tryRevive(MonsterOnLocation $locationMonster, Battle $battle, AttackResultDTO $result): bool
    {
        if ((int) $locationMonster->hp_now > 0) {
            return false;
        }

        $monster = $locationMonster->monster;
        if (! $monster->isBoss()) {
            return false;
        }

        /** @var BossMechanic|null $mechanic */
        $mechanic = $monster->mechanics()
            ->where('mechanic_type', BossMechanicType::REVIVE->value)
            ->where('is_active', true)
            ->first();
        if ($mechanic === null) {
            return false;
        }

        $config = $mechanic->effectiveConfig();
        $maxRevives = max(1, (int) ($config['max_revives'] ?? 1));
        if ((int) $locationMonster->revives_used >= $maxRevives) {
            return false;
        }

        $percent = max(1, min(100, (int) ($config['hp_percent'] ?? 50)));
        $locationMonster->revives_used = (int) $locationMonster->revives_used + 1;
        $locationMonster->hp_now = max(1, (int) round((int) $locationMonster->hp_max * $percent / 100));
        $locationMonster->last_regen_at = now();
        $locationMonster->save();

        // Яды, ожоги и оглушения прошлой «жизни» не переходят в новую.
        MonsterActiveEffect::where('location_monster_id', $locationMonster->id)->delete();

        $this->resetBattleState($monster->mechanics()->get(), $battle, (bool) ($config['resummon'] ?? true));

        $result->log(BattleLogTranslator::format(
            '<p><b class="color-legendary">🔥 %s рассыпается пеплом… и тут же собирается вновь! Здоровье восстановлено до %d%%.</b></p>',
            BattleLogTranslator::contentName($monster),
            $percent,
        ));

        return true;
    }

    /** @param iterable<BossMechanic> $mechanics */
    private function resetBattleState(iterable $mechanics, Battle $battle, bool $resummon): void
    {
        $metadata = $battle->boss_metadata ?? [];
        unset($metadata['immunity'], $metadata['shield']);

        if ($resummon) {
            foreach ($mechanics as $mechanic) {
                if ($mechanic->mechanic_type === BossMechanicType::SUMMON_MINIONS) {
                    unset($metadata['mechanic_data']["mechanic_{$mechanic->id}_last_turn"]);
                }
            }
        }

        $battle->boss_metadata = $metadata;
        $battle->save();
    }
}
