<?php

declare(strict_types=1);

namespace App\Modules\Share\Domain\Enums;

/**
 * Группа эффектов предмета. В бою использование любого предмета группы
 * ставит откат на все остальные предметы этой же группы.
 */
enum ItemEffectGroup: string
{
    case RECOVERY_POTION_HP = 'recovery_potion_hp';
    case RECOVERY_POTION_MP = 'recovery_potion_mp';
    case RECOVERY_FOOD_HP = 'recovery_food_hp';
    case RECOVERY_FOOD_MP = 'recovery_food_mp';

    public function label(): string
    {
        return match ($this) {
            self::RECOVERY_POTION_HP => __('Восстановление: зелья здоровья'),
            self::RECOVERY_POTION_MP => __('Восстановление: зелья маны'),
            self::RECOVERY_FOOD_HP => __('Восстановление: еда здоровья'),
            self::RECOVERY_FOOD_MP => __('Восстановление: еда маны'),
        };
    }

    /** Цвет названия группы в описании предмета. */
    public function color(): string
    {
        return match ($this) {
            self::RECOVERY_POTION_HP, self::RECOVERY_POTION_MP => '#1F6FC5',
            self::RECOVERY_FOOD_HP, self::RECOVERY_FOOD_MP => '#2E8B1F',
        };
    }
}
