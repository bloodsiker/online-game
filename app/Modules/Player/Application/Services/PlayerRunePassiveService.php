<?php

declare(strict_types=1);

namespace App\Modules\Player\Application\Services;

use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Share\Domain\Enums\CombatPassiveType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;

/**
 * Пассивки читаются live из экипировки игрока (см.
 * PlayerStatService::equipmentStatModifiers()), без синхронизации в
 * отдельную таблицу (в отличие от клановых скиллов, которые копируются в
 * player_magic_skills при вступлении в клан/прокачке). Источник — либо
 * вплавленная в слот руна, либо встроенная пассивка самого предмета
 * (ShareItem::innate_passive_type, премиум-оружие без нужды в руне).
 */
class PlayerRunePassiveService
{
    public function __construct(
        private readonly PlayerEquipmentLoader $equipmentLoader,
    ) {}

    /**
     * @return list<array{type: CombatPassiveType, value: int, runeName: string, runeShareItemId: int, itemName: string, handSide: ?string, source: ShareItem, isInnate: bool}>
     */
    public function resolve(Player $player): array
    {
        $equip = $this->equipmentLoader->load($player);

        if (! $equip) {
            return [];
        }

        // handSide != null только для рук — пассивка привязана к конкретному
        // оружию (см. AttackService::applyOffensiveRunePassives()), у брони и
        // прочей экипировки такой привязки нет — они срабатывают от любого удара.
        $handSlots = ['left' => $equip->handLeft, 'right' => $equip->handRight];

        $otherSlots = [
            ...$equip->jewelryItems(),
            $equip->helmetSlot, $equip->shoulderSlot, $equip->forearmSlot,
            $equip->armorSlot, $equip->leggingSlot, $equip->chainArmorSlot,
            $equip->cloakSlot, $equip->shoesSlot, $equip->glovesSlot,
            $equip->beltFirstSlot, $equip->beltSecondSlot,
            $equip->bagFirstSlot, $equip->bagSecondSlot,
        ];

        $passives = [];

        foreach ($handSlots as $handSide => $item) {
            if (! $item) {
                continue;
            }

            if ($item->itemInfo->innate_passive_type !== null) {
                $passives[] = [
                    'type' => $item->itemInfo->innate_passive_type,
                    'value' => (int) $item->itemInfo->innate_passive_value,
                    'runeName' => $item->itemInfo->name,
                    'runeShareItemId' => $item->itemInfo->id,
                    'itemName' => $item->itemInfo->name,
                    'handSide' => $handSide,
                    // Источник для лога боя: встроенная пассивка — сам предмет, иначе — руна
                    'source' => $item->itemInfo,
                    'isInnate' => true,
                ];
            }

            foreach ($item->runes as $rune) {
                if ($rune->passive_skill === null) {
                    continue;
                }

                $passives[] = [
                    'type' => CombatPassiveType::from($rune->passive_skill['type']),
                    'value' => (int) $rune->passive_skill['value'],
                    'runeName' => $rune->runeInfo->name,
                    'runeShareItemId' => $rune->runeInfo->id,
                    'itemName' => $item->itemInfo->name,
                    'handSide' => $handSide,
                    'source' => $rune->runeInfo,
                    'isInnate' => false,
                ];
            }
        }

        foreach (array_filter($otherSlots) as $item) {
            foreach ($item->runes as $rune) {
                if ($rune->passive_skill === null) {
                    continue;
                }

                $passives[] = [
                    'type' => CombatPassiveType::from($rune->passive_skill['type']),
                    'value' => (int) $rune->passive_skill['value'],
                    'runeName' => $rune->runeInfo->name,
                    'runeShareItemId' => $rune->runeInfo->id,
                    'itemName' => $item->itemInfo->name,
                    'handSide' => null,
                    'source' => $rune->runeInfo,
                    'isInnate' => false,
                ];
            }
        }

        return $passives;
    }

    /**
     * Суммарное значение всех пассивок данного типа (несколько рун с одной
     * и той же пассивкой складываются, как и обычные статы предметов).
     *
     * $requiredHandSide задаётся только для пассивок, привязанных к
     * конкретному удару оружия (Вампиризм/Оглушение/Двойной удар/Цепная
     * атака) — тогда учитываются пассивки этой руки плюс пассивки с
     * предметов вне рук (handSide === null). Для остального (Ярость, Щит,
     * Отражение) параметр не передаётся — они не привязаны к удару.
     *
     * $requiredHandSide === null также приходит от хитов не из руки (магия,
     * кулак — FightHitDTO::getHandSide()) — в этом случае фильтрации нет
     * специально: руна оружия в руке всё равно должна сработать, даже если
     * урон в этот раз нанесён заклинанием, а не самим оружием.
     *
     * @param  list<array{type: CombatPassiveType, value: int, runeName: string, runeShareItemId: int, itemName: string, handSide: ?string, source: ShareItem, isInnate: bool}>  $passives
     */
    public function totalValue(array $passives, CombatPassiveType $type, ?string $requiredHandSide = null): int
    {
        return array_sum(array_map(
            fn (array $p) => $p['value'],
            array_filter($passives, function (array $p) use ($type, $requiredHandSide) {
                if ($p['type'] !== $type) {
                    return false;
                }

                return $requiredHandSide === null || $p['handSide'] === null || $p['handSide'] === $requiredHandSide;
            }),
        ));
    }

    /**
     * Какой источник (руна или встроенная пассивка предмета) «сработал», когда шанс брошен по сумме
     * totalValue(): выбираем пропорционально вкладу каждого источника. Нужен только для подписи в логе.
     *
     * @param  list<array{type: CombatPassiveType, value: int, runeName: string, runeShareItemId: int, itemName: string, handSide: ?string, source: ShareItem, isInnate: bool}>  $passives
     * @return array{type: CombatPassiveType, value: int, runeName: string, runeShareItemId: int, itemName: string, handSide: ?string, source: ShareItem, isInnate: bool}|null
     */
    public function pickSource(array $passives, CombatPassiveType $type, ?string $requiredHandSide = null): ?array
    {
        $candidates = array_values(array_filter(
            $passives,
            static fn (array $p): bool => $p['type'] === $type
                && $p['value'] > 0
                && ($requiredHandSide === null || $p['handSide'] === null || $p['handSide'] === $requiredHandSide),
        ));

        if ($candidates === []) {
            return null;
        }

        $roll = random_int(1, array_sum(array_column($candidates, 'value')));
        foreach ($candidates as $candidate) {
            $roll -= $candidate['value'];
            if ($roll <= 0) {
                return $candidate;
            }
        }

        return $candidates[array_key_last($candidates)];
    }
}
