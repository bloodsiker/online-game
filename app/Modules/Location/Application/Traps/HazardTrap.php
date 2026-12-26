<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\Traps;

use App\Modules\Battle\Application\Services\Combat\TimedEffectDeathService;
use App\Modules\Interface\Application\Services\PlayerEffectStateBroadcaster;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrap;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Опасность местности (ядовитая вода, трясина…): одно попадание — урон в диапазоне `damage_percent`–`damage_percent_max`
 * от макс. HP (может убить), затем последствие конкретного типа (afterHit). Ставится и на переходы, и зоной.
 */
abstract class HazardTrap implements TrapType
{
    public function __construct(
        protected readonly PlayerStatService $statService,
        protected readonly TimedEffectDeathService $deathService,
        protected readonly PlayerEffectStateBroadcaster $effectBroadcaster,
    ) {}

    abstract protected function defaultDamagePercent(): int;

    abstract protected function hitMessage(): string;

    abstract protected function deathMessage(): string;

    /**
     * Последствие попадания для живого героя (эффект, увязание…), внутри транзакции после списания HP.
     *
     * @return list<string> дополнительные сообщения
     */
    /**
     * Доп. плейсхолдеры для текстов попадания и гибели (кроме :damage).
     *
     * @return array<string, int|string>
     */
    protected function textReplacements(LocationTrap $trap): array
    {
        return [];
    }

    abstract protected function afterHit(User $user, Player $player, LocationTrap $trap, int $hpMax): array;

    public function supportsZones(): bool
    {
        return true;
    }

    public function resolve(User $user, LocationTrap $trap): TrapOutcome
    {
        $player = null;

        $outcome = DB::transaction(function () use ($user, $trap, &$player): TrapOutcome {
            $player = Player::query()->whereKey($user->player_id)->lockForUpdate()->firstOrFail();
            $player->setRelation('user', $user);

            if ((int) $player->hp_now <= 0) {
                return TrapOutcome::nothing();
            }

            $hpMax = $this->statService->resolve($player)->getHpMax();
            $damage = TrapDamage::amount($hpMax, TrapDamage::rollPercent($trap, $this->defaultDamagePercent()));
            $player->hp_now = max(0, (int) $player->hp_now - $damage);

            if ((int) $player->hp_now <= 0) {
                $died = $this->deathService->handle($player, (string) $trap->name);
                $player->save();
                $user->setRelation('player', $player);

                return new TrapOutcome([TrapText::message($trap, 'death_message', $this->deathMessage(), ['damage' => $damage, ...$this->textReplacements($trap)])], died: $died);
            }

            $player->save();
            $user->setRelation('player', $player);

            return new TrapOutcome([
                TrapText::message($trap, 'hit_message', $this->hitMessage(), ['damage' => $damage, ...$this->textReplacements($trap)]),
                ...$this->afterHit($user, $player, $trap, $hpMax),
            ]);
        });

        if ($outcome->died && $player !== null) {
            $this->effectBroadcaster->broadcast($player);
        }

        return $outcome;
    }

    /** Общие поля формы: урон, предупреждение, тексты попадания и гибели. @return list<array<string, mixed>> */
    protected function commonFields(string $hitHint): array
    {
        return [
            ...TrapDamage::fields($this->defaultDamagePercent()),
            ['key' => 'warning', 'label' => 'Предупреждение на странице локации (RU)', 'kind' => 'text', 'default' => '', 'hint' => 'Показывается красным под описанием там, где ловушка действует. Для блуждающих очагов — только на текущих очагах. Пусто — без предупреждения.'],
            ['key' => 'warning_uk', 'label' => 'Предупреждение на странице локации (UK)', 'kind' => 'text', 'default' => ''],
            ['key' => 'hit_message', 'label' => 'Текст при срабатывании (RU)', 'kind' => 'text', 'default' => '', 'hint' => $hitHint],
            ['key' => 'hit_message_uk', 'label' => 'Текст при срабатывании (UK)', 'kind' => 'text', 'default' => ''],
            ['key' => 'death_message', 'label' => 'Текст при гибели (RU)', 'kind' => 'text', 'default' => ''],
            ['key' => 'death_message_uk', 'label' => 'Текст при гибели (UK)', 'kind' => 'text', 'default' => ''],
        ];
    }
}
