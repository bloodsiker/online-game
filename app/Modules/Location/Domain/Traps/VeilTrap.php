<?php

declare(strict_types=1);

namespace App\Modules\Location\Domain\Traps;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Battle\Application\Services\Combat\TimedEffectDeathService;
use App\Modules\Interface\Application\Services\PlayerEffectStateBroadcaster;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrap;
use App\Modules\Player\Domain\Services\PlayerStatService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Заговорённая пелена (туман ведьмы и т.п.): без оберега в рюкзаке (`key_share_item_id`) переход не удаётся —
 * пелена отнимает `damage_percent` % максимального HP (может убить) и выбрасывает героя в случайную локацию
 * карты `map_id` (0 — карта, на которой стоит ловушка). С оберегом — проход как обычно.
 *
 * config: to_location_id, key_share_item_id, damage_percent (25), map_id (0),
 * veil_message / death_message (+ суффикс _uk) — тексты, плейсхолдер :damage.
 */
final readonly class VeilTrap implements TrapType
{
    public function __construct(
        private PlayerStatService $statService,
        private TimedEffectDeathService $deathService,
        private PlayerEffectStateBroadcaster $effectBroadcaster,
        private BackpackService $backpackService,
    ) {}

    public function label(): string
    {
        return 'Пелена (нужен оберег, иначе урон и выброс в случайную локацию)';
    }

    public function configFields(): array
    {
        return [
            ['key' => 'to_location_id', 'label' => 'Только при переходе в локацию (ID, необязательно)', 'kind' => 'number', 'default' => 0, 'hint' => 'Вектор «эта локация → указанная». 0 — любой выход в выбранном направлении.'],
            ['key' => 'key_share_item_id', 'label' => 'Оберег — ID предмета в рюкзаке', 'kind' => 'number', 'default' => 0, 'hint' => 'С этим предметом в рюкзаке пелена пропускает. 0 — не пропускает никого.'],
            ['key' => 'damage_percent', 'label' => 'Урон, % от макс. HP', 'kind' => 'number', 'default' => 25, 'hint' => 'Может убить, если HP меньше урона.'],
            ['key' => 'map_id', 'label' => 'Карта для выброса (ID)', 'kind' => 'number', 'default' => 0, 'hint' => '0 — карта локации с ловушкой.'],
            ['key' => 'warning', 'label' => 'Предупреждение на странице локации (RU)', 'kind' => 'text', 'default' => ''],
            ['key' => 'warning_uk', 'label' => 'Предупреждение на странице локации (UK)', 'kind' => 'text', 'default' => ''],
            ['key' => 'veil_message', 'label' => 'Текст при выбросе (RU)', 'kind' => 'text', 'default' => '', 'hint' => ':damage — полученный урон. Пусто — стандартный текст.'],
            ['key' => 'veil_message_uk', 'label' => 'Текст при выбросе (UK)', 'kind' => 'text', 'default' => ''],
            ['key' => 'death_message', 'label' => 'Текст при гибели (RU)', 'kind' => 'text', 'default' => ''],
            ['key' => 'death_message_uk', 'label' => 'Текст при гибели (UK)', 'kind' => 'text', 'default' => ''],
        ];
    }

    public function resolve(User $user, LocationTrap $trap): TrapOutcome
    {
        if ($this->hasCharm($user, $trap)) {
            return TrapOutcome::nothing();
        }

        $percent = max(0, min(100, (int) $trap->setting('damage_percent', 25)));
        $player = null;

        $outcome = DB::transaction(function () use ($user, $trap, $percent, &$player): TrapOutcome {
            $player = Player::query()->whereKey($user->player_id)->lockForUpdate()->firstOrFail();
            $player->setRelation('user', $user);

            if ((int) $player->hp_now <= 0) {
                return TrapOutcome::nothing();
            }

            $damage = $percent > 0 ? max(1, (int) round($this->statService->resolve($player)->getHpMax() * $percent / 100)) : 0;
            $player->hp_now = max(0, (int) $player->hp_now - $damage);

            if ((int) $player->hp_now <= 0) {
                $died = $this->deathService->handle($player, (string) $trap->name);
                $player->save();
                $user->setRelation('player', $player);

                return new TrapOutcome([
                    $this->message($trap, 'death_message', 'Пелена смыкается над вами, и туман выпивает последние силы. Болото забирает ещё одного путника.', ['damage' => $damage]),
                ], died: $died);
            }

            $player->save();
            $user->setRelation('player', $player);

            return new TrapOutcome(
                [$this->message($trap, 'veil_message', 'Туман сгущается, и шёпот ведьмы забирается под кожу. Вы теряете дорогу и приходите в себя совсем в другой части болота. Получено урона: :damage.', ['damage' => $damage])],
                stopped: true,
                redirectLocationId: $this->randomLocation($trap),
            );
        });

        if ($outcome->died && $player !== null) {
            $this->effectBroadcaster->broadcast($player);
        }

        return $outcome;
    }

    private function hasCharm(User $user, LocationTrap $trap): bool
    {
        $charmId = (int) $trap->setting('key_share_item_id', 0);

        return $charmId > 0 && ($this->backpackService->countByShareItemIds($user, [$charmId])[$charmId] ?? 0) > 0;
    }

    /** Случайная обычная локация карты (не данж, не закрытая квестом, не сама ловушка и не цель перехода). */
    private function randomLocation(LocationTrap $trap): ?int
    {
        $mapId = (int) $trap->setting('map_id', 0) ?: (int) Location::query()->whereKey($trap->location_id)->value('map_id');
        if ($mapId <= 0) {
            return null;
        }

        $id = Location::query()
            ->where('map_id', $mapId)
            ->whereNull('dungeon_id')
            ->where('is_locked', false)
            ->whereKeyNot(array_filter([(int) $trap->location_id, (int) $trap->setting('to_location_id', 0)]))
            ->inRandomOrder()
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    /** @param array<string, int|string> $replace */
    private function message(LocationTrap $trap, string $key, string $default, array $replace = []): string
    {
        $custom = app()->getLocale() === 'uk' ? (string) $trap->setting($key.'_uk', '') : '';
        $custom = $custom !== '' ? $custom : (string) $trap->setting($key, '');
        $replace = array_map('strval', $replace);

        return $custom !== '' ? strtr($custom, array_combine(array_map(static fn (string $name): string => ':'.$name, array_keys($replace)), $replace) ?: []) : __($default, $replace);
    }
}
