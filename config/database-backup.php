<?php

return [
    // На dev выключено: там хватает ночного дампа панели деплоя.
    'enabled' => (bool) env('DB_BACKUP_ENABLED', true),
    // Большие журналы боёв: в копию идёт только структура таблиц, без строк.
    'ignore_table_data' => ['battle_round_hits', 'battle_rounds', 'battle_details'],
    'path' => env('DB_BACKUP_PATH', storage_path('app/backups/database')),
    'mysqldump_binary' => env('MYSQLDUMP_BINARY', 'mysqldump'),
    'timeout_seconds' => (int) env('DB_BACKUP_TIMEOUT', 1800),
];
