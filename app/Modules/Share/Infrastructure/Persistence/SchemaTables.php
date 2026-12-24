<?php

declare(strict_types=1);

namespace App\Modules\Share\Infrastructure\Persistence;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Есть ли таблица в базе — без запроса к information_schema на каждом вызове.
 *
 * Часть модулей проверяет таблицу перед работой (тесты и свежие окружения могут её не иметь).
 * Schema::hasTable() — это запрос к information_schema, а такие проверки стояли и на горячем пути
 * (каждый переход игрока, опрос уведомлений). Таблица после миграции уже не исчезает, поэтому
 * ответ «есть» запоминается в кэше навсегда; ответ «нет» не кэшируется — после миграции подхватится сразу.
 */
final class SchemaTables
{
    private const CACHE_PREFIX = 'schema-table-exists:';

    /** @var array<string, bool> */
    private array $known = [];

    public function __construct(private readonly Cache $cache) {}

    public function has(string ...$tables): bool
    {
        foreach ($tables as $table) {
            if (! $this->exists($table)) {
                return false;
            }
        }

        return true;
    }

    private function exists(string $table): bool
    {
        if ($this->known[$table] ?? false) {
            return true;
        }
        $key = self::CACHE_PREFIX.Schema::getConnection()->getDatabaseName().':'.$table;
        if ($this->cache->get($key) === true) {
            return $this->known[$table] = true;
        }
        if (! Schema::hasTable($table)) {
            return false;
        }
        $this->cache->forever($key, true);

        return $this->known[$table] = true;
    }
}
