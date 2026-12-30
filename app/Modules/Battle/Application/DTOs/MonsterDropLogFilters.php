<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\DTOs;

use App\Modules\Battle\Domain\Enums\MonsterDropDelivery;
use App\Modules\Share\Domain\Enums\ItemRarity;
use Illuminate\Http\Request;

final readonly class MonsterDropLogFilters
{
    public const PERIODS = ['24h' => '24 часа', '7d' => '7 дней', '30d' => '30 дней', 'all' => 'Всё время'];

    public function __construct(
        public string $item = '',
        public string $user = '',
        public string $monster = '',
        public bool $bossOnly = false,
        public ?ItemRarity $rarity = null,
        public ?MonsterDropDelivery $delivery = null,
        public string $period = '7d',
    ) {}

    public static function fromRequest(Request $request): self
    {
        $period = (string) $request->query('period', '7d');

        return new self(
            item: trim((string) $request->query('item', '')),
            user: trim((string) $request->query('user', '')),
            monster: trim((string) $request->query('monster', '')),
            bossOnly: $request->boolean('boss'),
            rarity: ItemRarity::tryFrom((string) $request->query('rarity', '')),
            delivery: MonsterDropDelivery::tryFrom((string) $request->query('delivery', '')),
            period: array_key_exists($period, self::PERIODS) ? $period : '7d',
        );
    }

    public function since(): ?\DateTimeInterface
    {
        return match ($this->period) {
            '24h' => now()->subDay(),
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => null,
        };
    }
}
