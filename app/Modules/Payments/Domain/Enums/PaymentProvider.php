<?php

declare(strict_types=1);

namespace App\Modules\Payments\Domain\Enums;

enum PaymentProvider: string
{
    case MANUAL = 'manual';
    case HELEKET = 'heleket';
    case TRYBIT = 'trybit';
    case MONOBANK = 'monobank';
    case LUKO = 'luko';

    /** Онлайн-провайдеры в порядке показа на странице ордера. @return list<self> */
    public static function online(): array
    {
        return [self::MONOBANK, self::HELEKET, self::TRYBIT, self::LUKO];
    }

    /** Провайдеры вкладки страницы пополнения: usdt — криптовалюта, uah — карта в гривне, rub — LUKO. @return list<self> */
    public static function forCurrency(string $currency): array
    {
        return match ($currency) {
            'usdt' => [self::HELEKET, self::TRYBIT],
            'uah' => [self::MONOBANK],
            'rub' => [self::LUKO],
            default => [],
        };
    }

    public function isOnline(): bool
    {
        return $this !== self::MANUAL;
    }

    public function isCrypto(): bool
    {
        return $this === self::HELEKET || $this === self::TRYBIT;
    }

    public function title(): string
    {
        return match ($this) {
            self::MANUAL => 'Вручную',
            self::HELEKET => 'Heleket',
            self::TRYBIT => 'Trybit',
            self::MONOBANK => 'monobank',
            self::LUKO => 'LUKO.cash',
        };
    }

    /** Способ оплаты для админки и уведомлений. */
    public function method(): string
    {
        return match ($this) {
            self::MANUAL => 'Ручное подтверждение',
            self::HELEKET, self::TRYBIT => 'Криптовалюта (вкладка USDT)',
            self::MONOBANK => 'Карта в гривне (вкладка UAH)',
            self::LUKO => 'СБП, карта МИР (вкладка RUB)',
        };
    }

    /** Переменные окружения с ключами. */
    public function envKeys(): string
    {
        return match ($this) {
            self::MANUAL => '',
            self::HELEKET => 'HELEKET_MERCHANT_UUID, HELEKET_PAYMENT_API_KEY',
            self::TRYBIT => 'TRYBIT_SHOP_ID, TRYBIT_API_KEY, TRYBIT_SECRET_KEY',
            self::MONOBANK => 'MONOBANK_TOKEN',
            self::LUKO => 'LUKO_PUBLIC_KEY, LUKO_SECRET_KEY',
        };
    }
}
