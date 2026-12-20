<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Application\UseCases\Admin;

use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryMap;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasurySettings;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryTier;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Админка: общий зал, Искра, продление времени и параметры каждой редкости руны. */
final readonly class SaveTreasurySettings
{
    /**
     * @param  array{hall_location_id: int, spark_share_item_id: int, extension_seconds: int, extension_chance_percent: int}  $settings
     * @param  array<int, array{spark_cost: int, keys_phase_seconds: int, hall_seconds: int, chest_count: int, hall_location_id: ?int}>  $tiers  ключ — id редкости
     *
     * @throws ValidationException
     */
    public function execute(array $settings, array $tiers): void
    {
        $hallDungeonId = Location::query()->whereKey($settings['hall_location_id'])->value('dungeon_id');
        $errors = [];
        if ($hallDungeonId === null) {
            $errors['hall_location_id'] = 'Зал должен быть клеткой подземелья (отдельного, не карты сокровищницы).';
        } elseif (GodTreasuryMap::query()->where('dungeon_id', $hallDungeonId)->exists()) {
            $errors['hall_location_id'] = 'Зал не может лежать в подземелье одной из карт — вынесите его в своё подземелье.';
        }
        foreach ($tiers as $tierId => $values) {
            $tierHall = $values['hall_location_id'] ?? null;
            if ($tierHall === null) {
                continue;
            }
            $dungeonId = Location::query()->whereKey($tierHall)->value('dungeon_id');
            if ($dungeonId === null || GodTreasuryMap::query()->where('dungeon_id', $dungeonId)->exists()) {
                $errors["tiers.{$tierId}.hall_location_id"] = "Зал редкости #{$tierId}: нужна клетка отдельного подземелья, не карты сокровищницы.";
            }
        }
        if (! ShareItem::query()->whereKey($settings['spark_share_item_id'])->exists()) {
            $errors['spark_share_item_id'] = 'Предмет не найден.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($settings, $tiers): void {
            $row = GodTreasurySettings::current() ?? new GodTreasurySettings;
            $row->fill($settings)->save();
            foreach ($tiers as $tierId => $values) {
                GodTreasuryTier::query()->whereKey($tierId)->update($values);
            }
        });
    }
}
