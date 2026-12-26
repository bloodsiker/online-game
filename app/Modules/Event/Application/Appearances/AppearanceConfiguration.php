<?php

declare(strict_types=1);

namespace App\Modules\Event\Application\Appearances;

use App\Modules\Event\Infrastructure\Persistence\Models\AppearanceEvent;
use App\Modules\Event\Infrastructure\Persistence\Models\AppearanceMessageVariant;
use App\Modules\Event\Infrastructure\Persistence\Models\AppearanceRun;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AppearanceConfiguration
{
    public function __construct(private readonly AppearanceSchedule $schedule) {}

    public function save(array $input, ?AppearanceEvent $appearance): AppearanceEvent
    {
        $type = $appearance?->type ?? $input['type'] ?? null;
        $enabled = filter_var($input['auto_start_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $data = validator($input, [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['item', 'monster']), Rule::in([$type])],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:10080'],
            'auto_start_enabled' => ['sometimes', 'boolean'],
            'repeat_min_minutes' => [Rule::requiredIf($enabled), 'nullable', 'integer', 'min:1', 'max:525600'],
            'repeat_max_minutes' => [Rule::requiredIf($enabled), 'nullable', 'integer', 'min:1', 'max:525600', 'gte:repeat_min_minutes'],
            'map_ids' => ['required', 'array', 'min:1'], 'map_ids.*' => ['integer', 'distinct', 'exists:maps,id'],
        ])->validate();
        $data['auto_start_enabled'] = $enabled;

        return DB::transaction(function () use ($appearance, $data): AppearanceEvent {
            $event = $appearance ? AppearanceEvent::whereKey($appearance->id)->lockForUpdate()->firstOrFail() : new AppearanceEvent;
            $creating = ! $event->exists;
            $event->fill($data);
            $reschedule = $creating || $event->isDirty(['auto_start_enabled', 'repeat_min_minutes', 'repeat_max_minutes']);
            $event->save();
            if (! $event->auto_start_enabled || AppearanceRun::where('appearance_event_id', $event->id)->where('status', 'active')->exists()) {
                $event->next_start_at = null;
                $event->auto_start_error = null;
                $event->save();
            } elseif ($reschedule || $event->next_start_at === null) {
                $this->schedule->plan($event, now());
            }
            if ($creating) {
                foreach (AppearanceTexts::defaults($event->type) as $phase => $variants) {
                    foreach ($variants as $text) {
                        $event->messageVariants()->create(['phase' => $phase, 'text' => $text]);
                    }
                }
            }

            return $event;
        }, attempts: 3);
    }

    public function savePool(AppearanceEvent $appearance, array $input, ?int $entryId): void
    {
        DB::transaction(function () use ($appearance, $input, $entryId): void {
            $event = AppearanceEvent::whereKey($appearance->id)->lockForUpdate()->firstOrFail();
            $entry = $entryId === null ? null : $event->poolEntries()->findOrFail($entryId);
            $isItem = $event->type === 'item';
            $column = $isItem ? 'share_item_id' : 'monster_id';
            $data = validator($input, [
                'target_id' => ['required', 'integer', Rule::exists($isItem ? 'share_items' : 'monsters', 'id'),
                    Rule::unique('appearance_pool_entries', $column)->where('appearance_event_id', $event->id)->ignore($entry?->id)],
                'weight' => ['required', 'integer', 'min:0', 'max:1000000'],
                ...($isItem ? [
                    'quantity_min' => ['required', 'integer', 'min:1', 'max:10000'],
                    'quantity_max' => ['required', 'integer', 'min:1', 'max:10000', 'gte:quantity_min'],
                ] : []),
            ], [
                'quantity_max.gte' => 'Количество «До» должно быть не меньше количества «От».',
            ], ['quantity_min' => 'Количество от', 'quantity_max' => 'Количество до'])->validate();
            if ($isItem) {
                $target = ShareItem::findOrFail($data['target_id']);
                if ($data['quantity_max'] > 1 && ! $target->is_stackable) {
                    throw ValidationException::withMessages(['quantity_max' => 'Для нестакаемого предмета обе границы количества должны быть равны 1.']);
                }
            } else {
                $target = Monster::findOrFail($data['target_id']);
                if ($target->is_training_dummy) {
                    throw ValidationException::withMessages(['target_id' => 'Тренировочное чучело не может быть целью события.']);
                }
            }
            $values = [
                $column => $target->id,
                'quantity' => $isItem ? (int) $data['quantity_min'] : 1,
                'quantity_max' => $isItem ? (int) $data['quantity_max'] : null,
                'weight' => (int) $data['weight'],
            ];
            if ($entry) {
                $entry->update($values);
            } else {
                $event->poolEntries()->create($values);
            }
        }, attempts: 3);
    }

    public function saveMessage(AppearanceEvent $appearance, array $input, ?int $variantId): void
    {
        $data = validator($input, [
            'phase' => ['required', Rule::in(array_keys(AppearanceMessageVariant::PHASES))],
            'text' => ['required', 'array'], 'text.ru' => ['required', 'string', 'max:12000'], 'text.uk' => ['required', 'string', 'max:12000'],
        ])->validate();
        foreach (['ru', 'uk'] as $locale) {
            $translation = $data['text'][$locale];
            preg_match_all('/:[a-z_]+/i', $translation, $matches);
            if (array_diff($matches[0], [':territory', ':item', ':monster', ':player', ':players', ':player_pick', ':player_find']) || $translation !== strip_tags($translation)) {
                throw ValidationException::withMessages(['text.'.$locale => 'Разрешён обычный текст и переменные :territory, :item, :monster, :player, :players, :player_pick, :player_find.']);
            }
        }
        DB::transaction(function () use ($appearance, $variantId, $data): void {
            $event = AppearanceEvent::whereKey($appearance->id)->lockForUpdate()->firstOrFail();
            $values = ['phase' => $data['phase'], 'text' => array_intersect_key($data['text'], array_flip(['ru', 'uk']))];
            if ($variantId !== null) {
                $event->messageVariants()->findOrFail($variantId)->update($values);
            } else {
                $event->messageVariants()->create($values);
            }
        }, attempts: 3);
    }

    public function deleteEntry(AppearanceEvent $appearance, string $relation, int $id): void
    {
        abort_unless(in_array($relation, ['poolEntries', 'messageVariants'], true), 404);
        DB::transaction(function () use ($appearance, $relation, $id): void {
            $event = AppearanceEvent::whereKey($appearance->id)->lockForUpdate()->firstOrFail();
            $event->{$relation}()->findOrFail($id)->delete();
        }, attempts: 3);
    }
}
