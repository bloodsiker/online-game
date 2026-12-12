<?php

declare(strict_types=1);

namespace App\Modules\Effect\Domain\Enums;

enum ActiveEffectType: string
{
    case STUN = 'stun';
    case PARALYSIS = 'paralysis';
    case POISON = 'poison';
    case BLEED = 'bleed';
    case BURN = 'burn';
    case REGEN = 'regen';
    case EXP_BOOST = 'exp_boost';
    /** Безмолвие: запрет на использование заклинаний на время. */
    case SILENCE = 'silence';
    /** Ослепление: удары и заклинания могут промахнуться (current_value — шанс промаха в %). */
    case BLIND = 'blind';

    public function isStun(): bool
    {
        return $this === self::STUN;
    }

    public function isControl(): bool
    {
        return match ($this) {
            self::STUN, self::PARALYSIS => true,
            default => false,
        };
    }

    /** Статус на реальное время (секунды), который не пропускает ход, но ограничивает действия. */
    public function isRestriction(): bool
    {
        return match ($this) {
            self::SILENCE, self::BLIND => true,
            default => false,
        };
    }

    /** Эффект с реальным временем действия: контроль или ограничение. */
    public function isTimedStatus(): bool
    {
        return $this->isControl() || $this->isRestriction();
    }

    /** @return list<string> значения DoT-типов — для выборок в БД */
    public static function dotTypes(): array
    {
        return array_values(array_map(
            static fn (self $type): string => $type->value,
            array_filter(self::cases(), static fn (self $type): bool => $type->isDoT()),
        ));
    }

    public function isDoT(): bool
    {
        return match ($this) {
            self::POISON, self::BLEED, self::BURN => true,
            default => false,
        };
    }

    public function isHoT(): bool
    {
        return $this === self::REGEN;
    }

    public function emoji(): string
    {
        return match ($this) {
            self::STUN => '💫',
            self::PARALYSIS => '⚡',
            self::POISON => '☠️',
            self::BLEED => '🩸',
            self::BURN => '🔥',
            self::REGEN => '💚',
            self::EXP_BOOST => '✨',
            self::SILENCE => '🤐',
            self::BLIND => '🌫️',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::STUN => 'Оглушение',
            self::PARALYSIS => 'Паралич',
            self::POISON => 'Отравление',
            self::BLEED => 'Кровотечение',
            self::BURN => 'Ожог',
            self::REGEN => 'Регенерация',
            self::EXP_BOOST => 'Прилив опыта',
            self::SILENCE => 'Безмолвие',
            self::BLIND => 'Ослепление',
        };
    }
}
