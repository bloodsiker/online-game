<?php

return [
    // Changes the public homepage's login/registration buttons to the launch signup dialog.
    'prelaunch' => (bool) env('GAME_PRELAUNCH', false),

    // Адрес техподдержки на главной. В HTML не попадает открытым текстом (components/protected-email).
    // Публичный Telegram-канал новостей игры.
    'telegram_channel' => env('TELEGRAM_CHANNEL_URL', 'https://t.me/eternum_rpg'),

    // Вход в данжи для игроков (админ входит всегда). Пока данжи не настроены — выключено.
    'dungeons_entry_enabled' => (bool) env('DUNGEONS_ENTRY_ENABLED', false),

    'support_email' => env('SUPPORT_EMAIL', 'eternum.rpg.game@gmail.com'),

    // Хранение боёв: завершённые бои старше N дней удаляются целиком (раунды, удары, участники, урон), так же мёртвые спавны монстров.
    // Бои с боссами не трогаются: на них ссылаются главная страница и лог побед. История запусков планировщика — отдельный срок.
    'battle_log_retention_days' => (int) env('BATTLE_LOG_RETENTION_DAYS', 3),
    // Бои с боссами целиком не удаляются (на них держатся лог побед и рейтинг), но их раунды и удары стираются через N дней.
    'boss_battle_log_retention_days' => (int) env('BOSS_BATTLE_LOG_RETENTION_DAYS', 60),
    'scheduler_history_retention_days' => (int) env('SCHEDULER_HISTORY_RETENTION_DAYS', 7),

    // Потолок личного хранилища героя: «Свиток расширения хранилища» не поднимает вместимость выше этого числа ячеек.
    'warehouse_max_capacity' => (int) env('WAREHOUSE_MAX_CAPACITY', 200),

    // Снижение агрессии мелких монстров с ростом игрока: при разнице уровней больше grace_levels шанс нападения
    // умножается на 0,5^((разница − grace_levels) / half_life_levels), но не ниже floor и не ниже min_chance (%).
    // Боссов не касается. AGGRESSION_LEVEL_SCALING=false — выключить.
    'aggression_level_scaling' => [
        'enabled' => (bool) env('AGGRESSION_LEVEL_SCALING', true),
        'grace_levels' => (int) env('AGGRESSION_GRACE_LEVELS', 20),
        'half_life_levels' => (int) env('AGGRESSION_HALF_LIFE_LEVELS', 30),
        'floor' => (float) env('AGGRESSION_FLOOR', 0.6),
        'min_chance' => (float) env('AGGRESSION_MIN_CHANCE', 10),
    ],

    // Руны: сколько рунных слотов можно открыть в предмете по его типу (нет в списке — руны не вставляются)
    // и сколько мест рюкзака даёт «Руна вместимости» (руна с целью bag) по редкости — фиксированно, без броска.
    'runes' => [
        'slots' => [
            'weapon' => 3,
            'shield' => 3,
            'bag' => 1,
        ],
        'bag_slot_bonus' => [
            'common' => 1,
            'uncommon' => 2,
            'rare' => 3,
            'epic' => 4,
            'legendary' => 5,
            'heroic' => 6,
        ],
    ],

    'online_timeout_minutes' => (int) env('PLAYER_ONLINE_TIMEOUT_MINUTES', 30),
    'who_online_timeout_minutes' => 5,
    /*
    |--------------------------------------------------------------------------
    | Синхронизация состояния игрока
    |--------------------------------------------------------------------------
    |
    | Главный игровой интерфейс раз в этот интервал обновляет онлайн, HP/MP
    | и активные эффекты. Для эффектов без собственного tick_interval этот
    | интервал также является периодом реального тика.
    |
    */
    'player_heartbeat_seconds' => 10,

    /*
    | DoT на монстрах в реальном времени (команда battle:tick-monster-dots):
    | как часто снимать накопленные тики и как часто писать строку-сумму в лог боя.
    */
    'monster_dot_tick_seconds' => (int) env('MONSTER_DOT_TICK_SECONDS', 2),
    'monster_dot_log_seconds' => (int) env('MONSTER_DOT_LOG_SECONDS', 10),

    /*
    |--------------------------------------------------------------------------
    | НПС-регистратор кланов
    |--------------------------------------------------------------------------
    | Имя НПС «Архивариус Вудугри». При заходе к нему появляется кнопка
    | «Говорить», открывающая страницу клана (создание клана либо, если игрок
    | уже состоит в клане — информация об этом). Определяем по имени, чтобы
    | не зависеть от id НПС, который на чистой установке зависит от порядка
    | сидеров.
    */
    'clan_registrar_npc_name' => env('CLAN_REGISTRAR_NPC_NAME', 'Архивариус Вудугри'),

    /*
    |--------------------------------------------------------------------------
    | Наставник кланов
    |--------------------------------------------------------------------------
    |
    | Выдаёт клановые задания и открывает страницу развития клановых навыков.
    | Имя используется вместо id, чтобы сидеры оставались воспроизводимыми.
    |
    */
    'clan_mentor_npc_name' => env('CLAN_MENTOR_NPC_NAME', 'Магистр Рунвальд'),

    /*
    |--------------------------------------------------------------------------
    | Ежемесячный налог клана
    |--------------------------------------------------------------------------
    |
    | Налог оплачивается главой из клановой казны. При просрочке блокируются
    | клановый чат, навыки и хранилище, а банк остаётся доступен только главе.
    |
    */
    'clan_monthly_tax' => (int) env('CLAN_MONTHLY_TAX', 1000000),
];
