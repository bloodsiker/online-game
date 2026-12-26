<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\Traps;

use App\Modules\Battle\Application\Services\Combat\TimedEffectDeathService;
use App\Modules\Interface\Application\Services\PlayerEffectStateBroadcaster;
use App\Modules\Location\Application\Services\TrapStuckService;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrap;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/**
 * Трясина: урон в диапазоне от макс. HP и увязание — `stuck_seconds` секунд герой не может покинуть локацию.
 */
final class QuagmireTrap extends HazardTrap
{
    public function __construct(
        PlayerStatService $statService,
        TimedEffectDeathService $deathService,
        PlayerEffectStateBroadcaster $effectBroadcaster,
        private readonly TrapStuckService $stuck,
    ) {
        parent::__construct($statService, $deathService, $effectBroadcaster);
    }

    public function label(): string
    {
        return 'Трясина (урон + увязание)';
    }

    public function configFields(): array
    {
        return [
            ...$this->commonFields('Можно использовать :damage — полученный урон и :seconds — сколько секунд герой будет выбираться.'),
            ['key' => 'stuck_seconds', 'label' => 'Увязание, сек (нельзя уйти с локации)', 'kind' => 'number', 'default' => 20, 'hint' => '0 — без увязания, только урон.'],
            ['key' => 'stuck_message', 'label' => 'Текст при попытке уйти, пока увяз (RU)', 'kind' => 'text', 'default' => '', 'hint' => ':seconds — сколько ещё осталось. Пусто — стандартный текст.'],
            ['key' => 'stuck_message_uk', 'label' => 'Текст при попытке уйти, пока увяз (UK)', 'kind' => 'text', 'default' => ''],
        ];
    }

    protected function textReplacements(LocationTrap $trap): array
    {
        return ['seconds' => $this->stuckSeconds($trap)];
    }

    protected function defaultDamagePercent(): int
    {
        return 5;
    }

    protected function hitMessage(): string
    {
        return 'Земля под ногами расползается, и вы по пояс проваливаетесь в трясину. Получено урона: :damage.';
    }

    protected function deathMessage(): string
    {
        return 'Трясина медленно затягивает вас с головой. Над тёмной жижей лопается последний пузырь.';
    }

    protected function afterHit(User $user, Player $player, LocationTrap $trap, int $hpMax): array
    {
        $seconds = $this->stuckSeconds($trap);
        if ($seconds <= 0) {
            return [];
        }

        $this->stuck->stick(
            user: $user,
            seconds: $seconds,
            message: TrapText::message($trap, 'stuck_message', 'Трясина держит вас за ноги — выбраться получится только через :seconds сек.', ['seconds' => ':seconds']),
        );

        return [__('Вы увязли и сможете выбраться через :seconds сек.', ['seconds' => $seconds])];
    }

    private function stuckSeconds(LocationTrap $trap): int
    {
        return max(0, (int) $trap->setting('stuck_seconds', 20));
    }
}
