<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Application\UseCases\Admin;

use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryKey;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryMap;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryMechanismSlot;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryRun;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasurySettings;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryTier;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Админка: создание и правка карты сокровищницы. Проверяет, что дверь и печати стоят на клетках
 * выбранного подземелья, печати — на разных клетках и не на двери, а печатей столько же, сколько ключей.
 */
final readonly class SaveTreasuryMap
{
    /**
     * @param  array{tier_id: int, dungeon_id: int, door_location_id: int, start_location_id: ?int, is_active: bool, seals: list<array{location_id: int, name_ru: string, name_uk: string}>}  $data
     *
     * @throws ValidationException
     */
    public function execute(?GodTreasuryMap $map, array $data): GodTreasuryMap
    {
        $this->validate($map, $data);

        return DB::transaction(function () use ($map, $data): GodTreasuryMap {
            $map ??= new GodTreasuryMap;
            $map->fill([
                'tier_id' => $data['tier_id'],
                'dungeon_id' => $data['dungeon_id'],
                'door_location_id' => $data['door_location_id'],
                'start_location_id' => $data['start_location_id'],
                'is_active' => $data['is_active'],
            ])->save();

            // Активных походов нет (проверено выше) — старые строки механизмов только от брошенных походов.
            $oldSlots = GodTreasuryMechanismSlot::query()->where('map_id', $map->id)->pluck('id');
            DB::table('god_treasury_run_mechanisms')->whereIn('slot_id', $oldSlots)->delete();
            GodTreasuryMechanismSlot::query()->whereIn('id', $oldSlots)->delete();
            foreach ($data['seals'] as $seal) {
                GodTreasuryMechanismSlot::query()->create([
                    'map_id' => $map->id,
                    'location_id' => $seal['location_id'],
                    'name' => ['ru' => $seal['name_ru'], 'uk' => $seal['name_uk'] !== '' ? $seal['name_uk'] : $seal['name_ru']],
                ]);
            }

            return $map;
        });
    }

    /** @param  array{tier_id: int, dungeon_id: int, door_location_id: int, start_location_id: ?int, is_active: bool, seals: list<array{location_id: int, name_ru: string, name_uk: string}>}  $data */
    private function validate(?GodTreasuryMap $map, array $data): void
    {
        $errors = [];
        if (! GodTreasuryTier::query()->whereKey($data['tier_id'])->exists()) {
            $errors['tier_id'] = 'Редкость не найдена.';
        }
        if (GodTreasuryMap::query()->where('dungeon_id', $data['dungeon_id'])->when($map, fn ($q) => $q->whereKeyNot($map->id))->exists()) {
            $errors['dungeon_id'] = 'Это подземелье уже занято другой картой сокровищницы.';
        }
        $hallIds = GodTreasuryTier::query()->whereNotNull('hall_location_id')->pluck('hall_location_id')
            ->push(GodTreasurySettings::current()?->hall_location_id)->filter()->all();
        if ($hallIds !== [] && Location::query()->whereKey($hallIds)->where('dungeon_id', $data['dungeon_id'])->exists()) {
            $errors['dungeon_id'] = 'В этом подземелье лежит зал сокровищ — для карты нужно отдельное подземелье.';
        }
        $cells = Location::query()->where('dungeon_id', $data['dungeon_id'])->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        if (! in_array($data['door_location_id'], $cells, true)) {
            $errors['door_location_id'] = 'Клетка двери должна быть в выбранном подземелье.';
        }
        if ($data['start_location_id'] !== null && ! in_array($data['start_location_id'], $cells, true)) {
            $errors['start_location_id'] = 'Стартовая клетка должна быть в выбранном подземелье.';
        }

        $keyCount = count(GodTreasuryKey::shareItemIds());
        $sealCells = array_map(static fn (array $seal): int => $seal['location_id'], $data['seals']);
        if (count($sealCells) !== $keyCount) {
            $errors['seals'] = "Нужно ровно {$keyCount} печати — по числу ключей.";
        } elseif (array_diff($sealCells, $cells) !== []) {
            $errors['seals'] = 'Все печати должны быть в выбранном подземелье.';
        } elseif (count(array_unique($sealCells)) !== count($sealCells)) {
            $errors['seals'] = 'Печати должны стоять на разных клетках.';
        } elseif (in_array($data['door_location_id'], $sealCells, true)) {
            $errors['seals'] = 'Печать не может стоять на клетке двери.';
        } elseif (GodTreasuryMechanismSlot::query()->whereIn('location_id', $sealCells)
            ->when($map, fn ($q) => $q->where('map_id', '!=', $map->id))->exists()) {
            $errors['seals'] = 'Одна из клеток уже занята печатью другой карты.';
        }
        foreach ($data['seals'] as $seal) {
            if (trim($seal['name_ru']) === '') {
                $errors['seals'] ??= 'У каждой печати должно быть название.';
            }
        }

        if ($map !== null && self::hasActiveRuns($map)) {
            $errors['map'] = 'Карту сейчас проходят игроки. Выключите её и дождитесь, пока походы закончатся.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    public static function hasActiveRuns(GodTreasuryMap $map): bool
    {
        return GodTreasuryRun::query()->where('map_id', $map->id)->whereNotNull('dungeon_session_id')->exists();
    }
}
