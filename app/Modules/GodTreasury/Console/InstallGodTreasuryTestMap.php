<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Console;

use App\Modules\Monster\Domain\Services\MapMonstersCache;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Сокровищница богов для локальной базы: общий зал в своём подземелье, руны шести редкостей, ключи,
 * сундуки, выпадение рун и рецепты куба 5 → 1. Карт не создаёт — их рисуют и добавляют в админке.
 * Повторный запуск ничего не дублирует: всё ищется по name_legacy с префиксом god_treasury:.
 */
final class InstallGodTreasuryTestMap extends Command
{
    protected $signature = 'god-treasury:install-test-map {--spark=2456 : id Искры в share_items}';

    protected $description = 'Создать тестовую Сокровищницу богов (только для локальной базы)';

    /** code => [ru, uk, искр, секунд в зале, сундуков] */
    private const TIERS = [
        'common' => ['обычная', 'звичайна', 5, 120, 8],
        'uncommon' => ['необычная', 'незвичайна', 10, 180, 10],
        'rare' => ['редкая', 'рідкісна', 20, 240, 12],
        'epic' => ['эпическая', 'епічна', 40, 360, 16],
        'legendary' => ['легендарная', 'легендарна', 80, 480, 20],
        'heroic' => ['героическая', 'героїчна', 160, 600, 25],
    ];

    private const KEYS = [
        'bone' => ['Костяной ключ', 'Кістяний ключ'],
        'gold' => ['Золотой ключ', 'Золотий ключ'],
        'blood' => ['Кровавый ключ', 'Кривавий ключ'],
        'moon' => ['Лунный ключ', 'Місячний ключ'],
    ];

    private const BOSSES = ['Костяной Скорпион', 'Древний вампир', 'Азазель', 'Ведьма Омута'];

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Команда только для локальной базы. На прод — SQL с откатом.');

            return self::FAILURE;
        }
        $sparkId = (int) $this->option('spark');
        if (! DB::table('share_items')->where('id', $sparkId)->exists()) {
            $this->error("Искра с id {$sparkId} не найдена.");

            return self::FAILURE;
        }

        DB::transaction(function () use ($sparkId): void {
            $hallId = $this->installHall();
            $tiers = $this->installItems();
            $this->installModuleTables($hallId, $sparkId, $tiers);
            $this->installDrops($tiers);
            $this->installCube($tiers);
        });
        MapMonstersCache::flush();

        $this->info('Сокровищница богов установлена.');

        return self::SUCCESS;
    }

    /**
     * Общий зал сокровищ в своём подземелье. Карты сокровищницы сюда не входят:
     * их рисуют отдельно и добавляют в админке («Сокровищница богов»).
     */
    private function installHall(): int
    {
        $mapId = $this->firstOrInsert('maps', 'god_treasury:map', [
            'name' => $this->json('Сокровищница богов', 'Скарбниця богів'),
            'folder' => 'god_treasury/hall',
            'slug' => Str::random(10),
            'resp_location_id' => 6,
        ]);
        $hallDungeonId = $this->firstOrInsert('dungeons', 'god_treasury:hall_dungeon', [
            'name' => $this->json('Зал сокровищ', 'Зала скарбів'),
            'type' => 'linear',
            'is_active' => 0,
            'max_players' => 1,
            'cooldown_seconds' => 0,
            'death_behavior' => 'exit',
            'map_id' => $mapId,
            'return_location_id' => 6,
        ]);
        $hallId = $this->firstOrInsert('locations', 'god_treasury:hall', [
            'map_id' => $mapId,
            'dungeon_id' => $hallDungeonId,
            'name' => $this->json('Зал сокровищ', 'Зала скарбів'),
            'description' => $this->json('Сундуки богов. Успейте открыть как можно больше.', 'Скрині богів. Встигніть відкрити якомога більше.'),
            'count_monster' => 0,
        ]);
        DB::table('dungeons')->where('id', $hallDungeonId)->whereNull('first_location_id')->update(['first_location_id' => $hallId]);

        return $hallId;
    }

    /** @return array<string, array{rune: int, charged: int, chest: int}> */
    private function installItems(): array
    {
        $runeImage = DB::table('share_items')->where('type', 'rune')->whereNotNull('image')->value('image');
        $chestImage = DB::table('share_items')->where('type', 'chest')->whereNotNull('image')->value('image');
        $bound = ['is_droppable' => 0, 'is_give' => 0, 'is_sell' => 0, 'is_auction_sellable' => 0, 'is_warehouse_allowed' => 0, 'is_clan_warehouse_allowed' => 0];

        $tiers = [];
        foreach (self::TIERS as $code => [$ru, $uk, $sparks, $seconds]) {
            $rune = $this->firstOrInsert('share_items', 'god_treasury:rune:'.$code, [
                'type' => 'misc', 'rarity' => $code, 'image' => $runeImage, 'is_use' => 1, 'is_stackable' => 1, 'price' => 1,
                'name' => $this->json("Руна богов ({$ru})", "Руна богів ({$uk})"),
                'description' => $this->json(
                    "Зарядите Искрами, чтобы открыть Сокровищницу богов. Нужно Искр: {$sparks}.",
                    "Зарядіть Іскрами, щоб відкрити Скарбницю богів. Потрібно Іскор: {$sparks}.",
                ),
            ]);
            $minutes = intdiv($seconds, 60);
            $charged = $this->firstOrInsert('share_items', 'god_treasury:charged:'.$code, [
                'type' => 'misc', 'rarity' => $code, 'image' => $runeImage, 'is_use' => 1, 'is_stackable' => 0, 'price' => 0,
                'name' => $this->json("Заряженная руна богов ({$ru})", "Заряджена руна богів ({$uk})"),
                'description' => $this->json(
                    "Откройте, чтобы попасть в Сокровищницу богов. Время в зале: {$minutes} мин.",
                    "Відкрийте, щоб потрапити до Скарбниці богів. Час у залі: {$minutes} хв.",
                ),
            ] + $bound);
            $chest = $this->firstOrInsert('share_items', 'god_treasury:chest:'.$code, [
                'type' => 'chest', 'rarity' => $code, 'image' => $chestImage, 'is_stackable' => 0, 'price' => 0,
                'name' => $this->json("Сундук Сокровищницы ({$ru})", "Скриня Скарбниці ({$uk})"),
                'description' => $this->json('Сундук из Сокровищницы богов.', 'Скриня зі Скарбниці богів.'),
            ] + $bound);
            $this->effect($rune, 'charge_god_rune');
            $this->effect($charged, 'open_god_treasury');
            $tiers[$code] = ['rune' => $rune, 'charged' => $charged, 'chest' => $chest];
        }

        return $tiers;
    }

    /**
     * @param  array<string, array{rune: int, charged: int, chest: int}>  $tiers
     */
    private function installModuleTables(int $hallId, int $sparkId, array $tiers): void
    {
        $keyImage = DB::table('share_items')->where('type', 'key')->whereNotNull('image')->value('image');
        $bound = ['is_droppable' => 0, 'is_give' => 0, 'is_sell' => 0, 'is_auction_sellable' => 0, 'is_warehouse_allowed' => 0, 'is_clan_warehouse_allowed' => 0];
        foreach (self::KEYS as $code => [$ru, $uk]) {
            $key = $this->firstOrInsert('share_items', 'god_treasury:key:'.$code, [
                'type' => 'key', 'rarity' => 'rare', 'image' => $keyImage, 'is_stackable' => 0, 'price' => 0,
                'name' => $this->json($ru, $uk),
                'description' => $this->json('Открывает одну из печатей Сокровищницы богов.', 'Відкриває одну з печаток Скарбниці богів.'),
            ] + $bound);
            DB::table('god_treasury_keys')->insertOrIgnore(['share_item_id' => $key, 'created_at' => now(), 'updated_at' => now()]);
        }

        $order = 0;
        foreach (self::TIERS as $code => [, , $sparks, $seconds, $chests]) {
            DB::table('god_treasury_tiers')->updateOrInsert(['rune_share_item_id' => $tiers[$code]['rune']], [
                'charged_share_item_id' => $tiers[$code]['charged'],
                'chest_share_item_id' => $tiers[$code]['chest'],
                'spark_cost' => $sparks, 'keys_phase_seconds' => 900 + 180 * $order,
                'hall_seconds' => $seconds, 'chest_count' => $chests,
                'sort_order' => $order++, 'updated_at' => now(),
            ]);
            // Пока содержимое не настроено в админке — в сундуке 1–2 Искры.
            if (! DB::table('share_item_has_items')->where('parent_item_id', $tiers[$code]['chest'])->exists()) {
                DB::table('share_item_has_items')->insert([
                    'parent_item_id' => $tiers[$code]['chest'], 'share_item_id' => $sparkId,
                    'min_count' => 1, 'max_count' => 2, 'drop_chance' => 100, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        $settings = ['hall_location_id' => $hallId, 'spark_share_item_id' => $sparkId, 'updated_at' => now()];
        DB::table('god_treasury_settings')->exists()
            ? DB::table('god_treasury_settings')->update($settings)
            : DB::table('god_treasury_settings')->insert($settings + ['created_at' => now()]);
    }

    /** @param  array<string, array{rune: int, charged: int, chest: int}>  $tiers */
    private function installDrops(array $tiers): void
    {
        $common = $tiers['common']['rune'];
        $uncommon = $tiers['uncommon']['rune'];
        $mobs = DB::table('monsters')->where('is_boss', 0)->where('lvl', '>', 40)->pluck('id');
        foreach ($mobs as $monsterId) {
            $this->drop((int) $monsterId, $common, 0.1);
        }
        foreach (self::BOSSES as $name) {
            $bossId = DB::table('monsters')->where('is_boss', 1)->where('name->ru', $name)->value('id');
            if ($bossId === null) {
                $this->warn("Босс «{$name}» не найден — выпадение не добавлено.");

                continue;
            }
            $this->drop((int) $bossId, $common, 5);
            $this->drop((int) $bossId, $uncommon, 3);
        }
    }

    /** @param  array<string, array{rune: int, charged: int, chest: int}>  $tiers */
    private function installCube(array $tiers): void
    {
        $codes = array_keys(self::TIERS);
        $sort = (int) DB::table('item_assemblies')->where('type', 'combo_cube')->max('sort_order');
        for ($i = 0; $i < count($codes) - 1; $i++) {
            [$fromRu] = self::TIERS[$codes[$i]];
            [$toRu, $toUk] = self::TIERS[$codes[$i + 1]];
            $marker = 'cube_'.$codes[$i + 1];
            if (DB::table('item_assemblies')->where('legacy_recipe_snapshot->god_treasury', $marker)->exists()) {
                continue;
            }
            $sort += 10;
            $id = (int) DB::table('item_assemblies')->insertGetId([
                'name' => $this->json("Руна богов ({$toRu})", "Руна богів ({$toUk})"),
                'type' => 'combo_cube', 'result_mode' => 'fixed', 'is_active' => 1, 'sort_order' => $sort,
                'legacy_recipe_snapshot' => json_encode(['god_treasury' => $marker]), 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('item_assembly_components')->insert(['item_assembly_id' => $id, 'share_item_id' => $tiers[$codes[$i]]['rune'], 'count' => 5]);
            DB::table('item_assembly_rewards')->insert(['item_assembly_id' => $id, 'share_item_id' => $tiers[$codes[$i + 1]]['rune'], 'count' => 1, 'weight' => 1]);
            $this->line("Куб: 5 × {$fromRu} → 1 × {$toRu}");
        }
    }

    private function drop(int $monsterId, int $shareItemId, float $chance): void
    {
        DB::table('monster_has_items')->updateOrInsert(
            ['monster_id' => $monsterId, 'share_item_id' => $shareItemId],
            ['drop_chance' => $chance, 'min_count' => 1, 'max_count' => 1, 'updated_at' => now()],
        );
    }

    private function effect(int $shareItemId, string $type): void
    {
        DB::table('share_item_effects')->updateOrInsert(
            ['share_item_id' => $shareItemId, 'effect_type' => $type],
            ['value' => 0, 'value_type' => 'flat', 'updated_at' => now()],
        );
    }

    /** @param  array<string, mixed>  $values */
    private function firstOrInsert(string $table, string $legacy, array $values): int
    {
        $id = DB::table($table)->where('name_legacy', $legacy)->value('id');
        if ($id !== null) {
            return (int) $id;
        }

        return (int) DB::table($table)->insertGetId(['name_legacy' => $legacy, 'created_at' => now(), 'updated_at' => now()] + $values);
    }

    private function json(string $ru, string $uk): string
    {
        return json_encode(['ru' => $ru, 'uk' => $uk], JSON_UNESCAPED_UNICODE);
    }
}
