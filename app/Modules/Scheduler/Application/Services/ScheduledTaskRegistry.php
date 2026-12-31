<?php

declare(strict_types=1);

namespace App\Modules\Scheduler\Application\Services;

use App\Modules\Auth\Infrastructure\GeoIp\GeoIpDatabaseUpdater;
use App\Modules\Battle\Application\Services\Battle\BossRespawnService;
use App\Modules\Battle\Application\UseCases\PruneBattleLogs;
use App\Modules\Clan\Application\UseCases\ProcessExpiredClanTaxes;
use App\Modules\Dungeon\Application\UseCases\GrantDungeonWeeklyRewards;
use App\Modules\Dungeon\Application\UseCases\ProcessExpiredClanBossRuns;
use App\Modules\Dungeon\Application\UseCases\ProcessExpiredDungeonRuns;
use App\Modules\Event\Application\Appearances\AppearanceService;
use App\Modules\Event\Application\Services\WorldEventLifecycleService;
use App\Modules\Festival\Application\Services\FestivalLifecycleService;
use App\Modules\Interface\Application\UseCases\ProcessDuePlayerStates;
use App\Modules\ItemSpawn\Application\Services\MapItemSpawner;
use App\Modules\Location\Application\Services\TrapHotspotRotator;
use App\Modules\Monster\Application\Services\MonsterMovementService;
use App\Modules\Monster\Application\UseCases\PruneDeadMonsterSpawns;
use App\Modules\Npc\Application\Services\NpcMovementService;
use App\Modules\Payments\Infrastructure\Nbu\NbuExchangeRate;
use App\Modules\Player\Application\UseCases\PruneExpiredPlayerInjuries;
use App\Modules\Scheduler\Application\UseCases\PruneScheduledTaskRuns;
use App\Modules\Scheduler\Domain\DTOs\ScheduledTaskDefinition;
use App\Modules\Scheduler\Domain\Enums\ScheduledTaskFrequency;
use App\Modules\Structure\Warehouse\Application\Services\WarehouseDeliveryService;
use App\Modules\Weather\Application\Services\WeatherService;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Console\Output\BufferedOutput;

class ScheduledTaskRegistry
{
    public const DELETE_EXPIRED_LOCATION_ITEMS = 'items.delete_expired_location';

    public const PRUNE_EXPIRED_INJURIES = 'players.prune_expired_injuries';

    public const PROCESS_EXPIRED_CLAN_TAXES = 'clans.process_expired_taxes';

    public const PROCESS_PLAYER_STATES = 'players.process_state';

    public const PROCESS_WORLD_EVENTS = 'events.process_world_events';

    public const PROCESS_DUNGEON_RUNS = 'dungeons.process_expired_runs';

    public const PROCESS_CLAN_BOSS_RUNS = 'dungeons.process_expired_clan_boss_runs';

    public const DUNGEON_WEEKLY_REWARDS = 'dungeons.weekly_rewards';

    public const DATABASE_BACKUP = 'system.database_backup';

    public const PRUNE_OLD_LOGS = 'system.prune_old_logs';

    public const MOVE_NPCS = 'npcs.move';

    public const MOVE_MONSTERS = 'monsters.move';

    public const SYNC_NBU_RATE = 'payments.sync_nbu_rate';

    public const UPDATE_GEOIP = 'geoip.update';

    public const WEATHER_TICK = 'weather.tick';

    public const RESPAWN_BOSSES = 'monsters.respawn_bosses';

    public const SPAWN_MAP_ITEMS = 'locations.spawn_items';

    public const ROTATE_TRAP_HOTSPOTS = 'locations.rotate_trap_hotspots';

    public const PROCESS_FESTIVAL = 'festival.process';

    public const WAREHOUSE_DELIVERIES = 'warehouses.deliveries';

    public function __construct(
        private readonly ConsoleKernel $console,
        private readonly PruneExpiredPlayerInjuries $pruneExpiredPlayerInjuries,
        private readonly ProcessExpiredClanTaxes $processExpiredClanTaxes,
        private readonly ProcessDuePlayerStates $processDuePlayerStates,
        private readonly WorldEventLifecycleService $worldEventLifecycleService,
        private readonly ProcessExpiredDungeonRuns $processExpiredDungeonRuns,
        private readonly ProcessExpiredClanBossRuns $processExpiredClanBossRuns,
        private readonly DatabaseBackupService $databaseBackupService,
        private readonly NpcMovementService $npcMovementService,
        private readonly MonsterMovementService $monsterMovementService,
        private readonly NbuExchangeRate $nbuExchangeRate,
        private readonly WeatherService $weatherService,
        private readonly BossRespawnService $bossRespawnService,
        private readonly MapItemSpawner $mapItemSpawner,
        private readonly FestivalLifecycleService $festivalLifecycleService,
    ) {}

    /** @return array<string, ScheduledTaskDefinition> */
    public function all(): array
    {
        return [
            'events.appearances' => new ScheduledTaskDefinition(
                key: 'events.appearances',
                name: 'Событийные появления: запуск и завершение',
                description: 'Запускает появления в назначенное случайное время и завершает истёкшие; начатые бои завершаются штатно.',
                defaultFrequency: ScheduledTaskFrequency::EVERY_MINUTE,
                allowedFrequencies: [ScheduledTaskFrequency::EVERY_MINUTE],
                settingsMutable: false,
            ),
            self::WAREHOUSE_DELIVERIES => new ScheduledTaskDefinition(
                key: self::WAREHOUSE_DELIVERIES,
                name: 'Доставка между хранилищами',
                description: 'Зачисляет прибывшие грузы в личные и клановые хранилища, включая доставку игрокам в офлайне.',
                defaultFrequency: ScheduledTaskFrequency::EVERY_MINUTE,
                allowedFrequencies: [ScheduledTaskFrequency::EVERY_MINUTE],
                settingsMutable: false,
            ),
            self::MOVE_NPCS => new ScheduledTaskDefinition(
                key: self::MOVE_NPCS,
                name: 'Автоматическое перемещение NPC',
                description: 'Перемещает активных NPC по выбранной карте или списку локаций с индивидуальным интервалом.',
                defaultFrequency: ScheduledTaskFrequency::EVERY_MINUTE,
                allowedFrequencies: [ScheduledTaskFrequency::EVERY_MINUTE],
            ),
            self::ROTATE_TRAP_HOTSPOTS => new ScheduledTaskDefinition(
                key: self::ROTATE_TRAP_HOTSPOTS,
                name: 'Блуждающие ловушки: смена очагов',
                description: 'Ловушки в режиме «блуждающие очаги» (трясина и т.п.) по своему таймеру переносятся на новые случайные локации зоны.',
                defaultFrequency: ScheduledTaskFrequency::EVERY_MINUTE,
                allowedFrequencies: [ScheduledTaskFrequency::EVERY_MINUTE],
            ),
            self::RESPAWN_BOSSES => new ScheduledTaskDefinition(
                key: self::RESPAWN_BOSSES,
                name: 'Возрождение мировых боссов',
                description: 'Возвращает мировых боссов на их локации, как только наступило время респавна (не дожидаясь захода игрока).',
                defaultFrequency: ScheduledTaskFrequency::EVERY_MINUTE,
                allowedFrequencies: [ScheduledTaskFrequency::EVERY_MINUTE],
            ),
            self::PROCESS_FESTIVAL => new ScheduledTaskDefinition(
                key: self::PROCESS_FESTIVAL,
                name: 'Фестиваль «Равновесие Печатей»',
                description: 'Запускает фестиваль, переводит его на второй этап с подсчётом победителя, завершает и объявляет каждый этап в чате.',
                defaultFrequency: ScheduledTaskFrequency::EVERY_MINUTE,
                allowedFrequencies: [ScheduledTaskFrequency::EVERY_MINUTE],
                settingsMutable: false,
                lockSeconds: 60,
            ),
            self::SPAWN_MAP_ITEMS => new ScheduledTaskDefinition(
                key: self::SPAWN_MAP_ITEMS,
                name: 'Появление предметов на картах',
                description: 'Раскладывает на локациях карт предметы по правилам (грибы и т.п.): интервал, лимит карты и срок жизни задаются в правиле.',
                defaultFrequency: ScheduledTaskFrequency::EVERY_MINUTE,
                allowedFrequencies: [ScheduledTaskFrequency::EVERY_MINUTE],
            ),
            self::WEATHER_TICK => new ScheduledTaskDefinition(
                key: self::WEATHER_TICK,
                name: 'Смена погоды',
                description: 'Меняет погоду на картах, где закончилось текущее явление или ясная пауза (веса — map_weather_weights).',
                defaultFrequency: ScheduledTaskFrequency::EVERY_MINUTE,
                allowedFrequencies: [ScheduledTaskFrequency::EVERY_MINUTE],
            ),
            self::MOVE_MONSTERS => new ScheduledTaskDefinition(
                key: self::MOVE_MONSTERS,
                name: 'Автоматическое перемещение боссов',
                description: 'Перемещает активные мировые экземпляры боссов по соседним локациям выбранной карты или маршрута.',
                defaultFrequency: ScheduledTaskFrequency::EVERY_MINUTE,
                allowedFrequencies: [ScheduledTaskFrequency::EVERY_MINUTE],
            ),
            self::DELETE_EXPIRED_LOCATION_ITEMS => new ScheduledTaskDefinition(
                key: self::DELETE_EXPIRED_LOCATION_ITEMS,
                name: 'Очистка предметов на локациях',
                description: 'Удаляет просроченные предметы, оставленные на игровых локациях.',
                defaultFrequency: ScheduledTaskFrequency::EVERY_MINUTE,
                allowedFrequencies: [
                    ScheduledTaskFrequency::EVERY_MINUTE,
                    ScheduledTaskFrequency::EVERY_FIVE_MINUTES,
                    ScheduledTaskFrequency::EVERY_FIFTEEN_MINUTES,
                    ScheduledTaskFrequency::HOURLY,
                ],
            ),
            self::PRUNE_EXPIRED_INJURIES => new ScheduledTaskDefinition(
                key: self::PRUNE_EXPIRED_INJURIES,
                name: 'Завершение травм',
                description: 'Снимает истёкшие травмы и освобождает занятые бинтами слоты экипировки.',
                defaultFrequency: ScheduledTaskFrequency::EVERY_MINUTE,
                allowedFrequencies: [
                    ScheduledTaskFrequency::EVERY_MINUTE,
                    ScheduledTaskFrequency::EVERY_FIVE_MINUTES,
                    ScheduledTaskFrequency::EVERY_FIFTEEN_MINUTES,
                ],
            ),
            self::PROCESS_EXPIRED_CLAN_TAXES => new ScheduledTaskDefinition(
                key: self::PROCESS_EXPIRED_CLAN_TAXES,
                name: 'Просроченные налоги кланов',
                description: 'Применяет ограничения к кланам, у которых закончился оплаченный период.',
                defaultFrequency: ScheduledTaskFrequency::EVERY_MINUTE,
                allowedFrequencies: [
                    ScheduledTaskFrequency::EVERY_MINUTE,
                    ScheduledTaskFrequency::EVERY_FIVE_MINUTES,
                    ScheduledTaskFrequency::EVERY_FIFTEEN_MINUTES,
                    ScheduledTaskFrequency::HOURLY,
                ],
            ),
            self::PROCESS_PLAYER_STATES => new ScheduledTaskDefinition(
                key: self::PROCESS_PLAYER_STATES,
                name: 'Состояния игроков',
                description: 'Обрабатывает регенерацию, периодический урон и истечение активных эффектов.',
                defaultFrequency: ScheduledTaskFrequency::EVERY_FIVE_SECONDS,
                allowedFrequencies: [ScheduledTaskFrequency::EVERY_FIVE_SECONDS],
                settingsMutable: false,
                lockSeconds: 60,
            ),
            self::PROCESS_WORLD_EVENTS => new ScheduledTaskDefinition(
                key: self::PROCESS_WORLD_EVENTS,
                name: 'Мировые события',
                description: 'Запускает и завершает события, создаёт событийные предметы и удаляет просроченные предметы из рюкзаков.',
                defaultFrequency: ScheduledTaskFrequency::EVERY_MINUTE,
                allowedFrequencies: [ScheduledTaskFrequency::EVERY_MINUTE],
                settingsMutable: false,
                lockSeconds: 60,
            ),
            self::PROCESS_DUNGEON_RUNS => new ScheduledTaskDefinition(
                key: self::PROCESS_DUNGEON_RUNS,
                name: 'Таймеры этажей данжей',
                description: 'Завершает просроченные этажи и выводит участников из данжа.',
                defaultFrequency: ScheduledTaskFrequency::EVERY_FIVE_SECONDS,
                allowedFrequencies: [ScheduledTaskFrequency::EVERY_FIVE_SECONDS],
                settingsMutable: false,
                lockSeconds: 60,
            ),
            self::PROCESS_CLAN_BOSS_RUNS => new ScheduledTaskDefinition(
                key: self::PROCESS_CLAN_BOSS_RUNS,
                name: 'Таймеры клан-боссов',
                description: 'Завершает клановые походы по общему таймеру. Отдельного ограничения времени на босса нет.',
                defaultFrequency: ScheduledTaskFrequency::EVERY_MINUTE,
                allowedFrequencies: [
                    ScheduledTaskFrequency::EVERY_MINUTE,
                    ScheduledTaskFrequency::EVERY_FIVE_MINUTES,
                    ScheduledTaskFrequency::EVERY_FIFTEEN_MINUTES,
                ],
            ),
            self::DUNGEON_WEEKLY_REWARDS => new ScheduledTaskDefinition(
                key: self::DUNGEON_WEEKLY_REWARDS,
                name: 'Недельные награды рейтинга данжей',
                description: 'Выдаёт призы топу прошлой недели бесконечных данжей («Бездонный Колодец»). Каждое место выдаётся один раз, повторный запуск безопасен.',
                defaultFrequency: ScheduledTaskFrequency::HOURLY,
                allowedFrequencies: [ScheduledTaskFrequency::EVERY_FIFTEEN_MINUTES, ScheduledTaskFrequency::HOURLY],
                lockSeconds: 600,
            ),
            self::PRUNE_OLD_LOGS => new ScheduledTaskDefinition(
                key: self::PRUNE_OLD_LOGS,
                name: 'Очистка старых логов',
                description: 'Удаляет завершённые бои старше срока хранения целиком — сам бой, участников, урон, раунды и удары (game.battle_log_retention_days, по умолчанию 3 дня); у боёв с боссами через game.boss_battle_log_retention_days (60 дней) стирает только раунды и удары — сам бой и лог побед остаются, мёртвые спавны монстров, на которые больше никто не ссылается, и историю запусков планировщика старше game.scheduler_history_retention_days (7 дней).',
                defaultFrequency: ScheduledTaskFrequency::HOURLY,
                allowedFrequencies: [ScheduledTaskFrequency::HOURLY, ScheduledTaskFrequency::DAILY],
                lockSeconds: 900,
                successHistoryIntervalSeconds: 86400,
            ),
            self::DATABASE_BACKUP => new ScheduledTaskDefinition(
                key: self::DATABASE_BACKUP,
                name: 'Резервная копия базы данных',
                description: 'Каждые 3 часа сохраняет сжатый дамп в storage/app/backups/database (журнал боёв — только структура, без строк; он есть в ночном полном дампе). За текущий день хранит все копии, за вчера — только последнюю; более старые удаляет. Выключается DB_BACKUP_ENABLED=false.',
                defaultFrequency: ScheduledTaskFrequency::EVERY_THREE_HOURS,
                allowedFrequencies: [ScheduledTaskFrequency::EVERY_THREE_HOURS],
                settingsMutable: false,
                lockSeconds: 3600,
                successHistoryIntervalSeconds: 3600,
            ),
            self::UPDATE_GEOIP => new ScheduledTaskDefinition(
                key: self::UPDATE_GEOIP,
                name: 'База GeoIP (страна и город по IP)',
                description: 'Раз в сутки проверяет, вышла ли новая ежемесячная база DB-IP Lite, и подменяет файл в storage/app/geoip. Если база за этот месяц уже есть, ничего не делает.',
                defaultFrequency: ScheduledTaskFrequency::DAILY,
                allowedFrequencies: [ScheduledTaskFrequency::DAILY],
                settingsMutable: false,
                lockSeconds: 900,
                successHistoryIntervalSeconds: 3600,
            ),
            self::SYNC_NBU_RATE => new ScheduledTaskDefinition(
                key: self::SYNC_NBU_RATE,
                name: 'Курс НБУ (USD/UAH)',
                description: 'Раз в сутки ночью загружает официальный курс НБУ на новый день в историю курсов. По нему считается сумма оплаты картой (plata by mono).',
                defaultFrequency: ScheduledTaskFrequency::DAILY,
                allowedFrequencies: [ScheduledTaskFrequency::DAILY],
                settingsMutable: false,
                lockSeconds: 300,
                successHistoryIntervalSeconds: 3600,
            ),
        ];
    }

    public function find(string $key): ScheduledTaskDefinition
    {
        return $this->all()[$key] ?? throw new InvalidArgumentException('Неизвестная задача планировщика.');
    }

    public function execute(string $key): string
    {
        return match ($key) {
            'events.appearances' => app(AppearanceService::class)->tick(),
            self::WAREHOUSE_DELIVERIES => sprintf('Завершено доставок: %d.', app(WarehouseDeliveryService::class)->completeDue()),
            self::MOVE_NPCS => sprintf('Перемещено NPC: %d.', $this->npcMovementService->moveDue(now())),
            self::MOVE_MONSTERS => sprintf('Перемещено боссов: %d.', $this->monsterMovementService->moveDue(now())),
            self::RESPAWN_BOSSES => sprintf('Возрождено боссов: %d.', $this->bossRespawnService->respawnDueWorldBosses()),
            self::ROTATE_TRAP_HOTSPOTS => sprintf('Сменили очаги ловушек: %d.', app(TrapHotspotRotator::class)->tick(now())),
            self::SPAWN_MAP_ITEMS => sprintf('Появилось предметов на картах: %d.', $this->mapItemSpawner->tick()),
            self::PROCESS_FESTIVAL => $this->processFestival(),
            self::WEATHER_TICK => sprintf('Погода сменилась на картах: %d.', $this->weatherService->tick()),
            self::DELETE_EXPIRED_LOCATION_ITEMS => $this->deleteExpiredLocationItems(),
            self::PRUNE_EXPIRED_INJURIES => sprintf(
                'Удалено истёкших травм: %d.',
                $this->pruneExpiredPlayerInjuries->execute(),
            ),
            self::PROCESS_EXPIRED_CLAN_TAXES => sprintf(
                'Обработано кланов: %d.',
                $this->processExpiredClanTaxes->execute(now()),
            ),
            self::PROCESS_PLAYER_STATES => sprintf(
                'Обработано игроков: %d.',
                $this->processDuePlayerStates->execute(now()),
            ),
            self::PROCESS_WORLD_EVENTS => $this->processWorldEvents(),
            self::PROCESS_DUNGEON_RUNS => sprintf(
                'Завершено просроченных прохождений: %d.',
                $this->processExpiredDungeonRuns->execute(now()),
            ),
            self::PROCESS_CLAN_BOSS_RUNS => sprintf(
                'Обработано клан-боссов: %d.',
                $this->processExpiredClanBossRuns->execute(now()),
            ),
            self::DUNGEON_WEEKLY_REWARDS => sprintf(
                'Выдано недельных наград данжей: %d.',
                app(GrantDungeonWeeklyRewards::class)->execute(now()),
            ),
            self::PRUNE_OLD_LOGS => $this->pruneOldLogs(),
            self::DATABASE_BACKUP => $this->createDatabaseBackup(),
            self::UPDATE_GEOIP => app(GeoIpDatabaseUpdater::class)->updateIfOutdated(),
            self::SYNC_NBU_RATE => sprintf('Курс НБУ: %s грн за 1 USD.', number_format($this->nbuExchangeRate->sync(), 4, '.', '')),
            default => throw new InvalidArgumentException('Неизвестная задача планировщика.'),
        };
    }

    private function pruneOldLogs(): string
    {
        $battles = app(PruneBattleLogs::class)->execute(
            now(),
            (int) config('game.battle_log_retention_days'),
            budgetSeconds: 120,
            bossRetentionDays: (int) config('game.boss_battle_log_retention_days'),
        );
        // После боёв: спавны, на которые ссылались удалённые бои, освободились.
        $spawns = app(PruneDeadMonsterSpawns::class)->execute(now(), (int) config('game.battle_log_retention_days'), budgetSeconds: 60);
        $runs = app(PruneScheduledTaskRuns::class)->execute(now(), (int) config('game.scheduler_history_retention_days'));

        return sprintf('Удалено боёв: %d (раундов: %d); раундов боёв с боссами: %d; мёртвых спавнов монстров: %d; записей истории планировщика: %d.', $battles['battles'], $battles['rounds'], $battles['bossRounds'], $spawns, $runs);
    }

    private function processFestival(): string
    {
        $stats = $this->festivalLifecycleService->tick(now());

        return sprintf('Запущено: %d; второй этап: %d; завершено: %d.', $stats['started'], $stats['rewards'], $stats['finished']);
    }

    private function deleteExpiredLocationItems(): string
    {
        $output = new BufferedOutput;
        $exitCode = $this->console->call('items:delete-expired-location', [], $output);

        if ($exitCode !== 0) {
            throw new RuntimeException('Команда очистки предметов завершилась с кодом '.$exitCode.'.');
        }

        return trim($output->fetch()) ?: 'Очистка завершена.';
    }

    private function processWorldEvents(): string
    {
        $now = now();
        $stats = $this->worldEventLifecycleService->tick($now);
        $expiredItems = $this->worldEventLifecycleService->deleteExpiredInventoryItems($now);

        return sprintf(
            'Запущено: %d; завершено: %d; создано целей: %d; удалено просроченных предметов: %d.',
            $stats['started'],
            $stats['finished'],
            $stats['spawned'],
            $expiredItems,
        );
    }

    private function createDatabaseBackup(): string
    {
        if (! (bool) config('database-backup.enabled', true)) {
            return 'Резервное копирование выключено (DB_BACKUP_ENABLED=false).';
        }

        $result = $this->databaseBackupService->execute();

        return sprintf(
            'Создана копия %s (%s); удалено старых файлов: %d.',
            $this->relativeBackupPath($result['path']),
            $this->formatBytes($result['size']),
            $result['deleted'],
        );
    }

    private function relativeBackupPath(string $path): string
    {
        $storagePath = rtrim(storage_path(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

        return str_starts_with($path, $storagePath)
            ? 'storage/'.str_replace(DIRECTORY_SEPARATOR, '/', substr($path, strlen($storagePath)))
            : $path;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' Б';
        }

        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1, ',', ' ').' КБ';
        }

        return number_format($bytes / (1024 * 1024), 1, ',', ' ').' МБ';
    }
}
