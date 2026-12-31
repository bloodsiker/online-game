<?php

declare(strict_types=1);

namespace App\Modules\AdminDashboard\Application\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;

/** Форматирование чисел, денег, дат и переводимых названий для блоков дашборда. */
final class DashboardFormatter
{
    public function money(int $minor, string $currency): string
    {
        return number_format(num: $minor / 100, decimals: 2, decimal_separator: ',', thousands_separator: ' ').' '.$currency;
    }

    public function number(int|float $value): string
    {
        $decimals = is_float($value) && floor($value) !== $value ? 2 : 0;

        return number_format(num: $value, decimals: $decimals, decimal_separator: ',', thousands_separator: ' ');
    }

    public function translated(?string $json, ?string $legacy, string $fallback): string
    {
        if ($json !== null && $json !== '') {
            $decoded = json_decode($json, true);

            if (is_array($decoded)) {
                $value = $decoded[app()->getLocale()] ?? $decoded['ru'] ?? reset($decoded);

                if (is_string($value) && $value !== '') {
                    return $value;
                }
            }
        }

        return $legacy !== null && $legacy !== '' ? $legacy : $fallback;
    }

    public function ago(mixed $value): string
    {
        return $value !== null ? CarbonImmutable::parse($value)->diffForHumans() : '—';
    }

    public function dateTime(mixed $value): string
    {
        return $value !== null ? CarbonImmutable::parse($value)->format('d.m H:i') : '—';
    }

    public function routeOrNull(string $name): ?string
    {
        return Route::has($name) ? route($name) : null;
    }
}
