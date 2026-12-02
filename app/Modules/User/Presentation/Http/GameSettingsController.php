<?php

declare(strict_types=1);

namespace App\Modules\User\Presentation\Http;

use App\Modules\Premium\Application\Services\PremiumBonusService;
use App\Modules\Telegram\Application\Services\TelegramLinkService;
use App\Modules\Telegram\Domain\Contracts\TelegramLinkRepository;
use App\Modules\User\Application\Services\GameSettingsService;
use App\Modules\User\Application\Services\PlayerVisibilityMaps;
use App\Modules\User\Presentation\Http\Requests\UpdateGameSettingsRequest;
use App\Modules\User\Presentation\Http\Requests\UpdateMapPlayersRequest;
use App\Modules\User\Presentation\Services\SettingsPagePresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class GameSettingsController
{
    public function show(Request $request, GameSettingsService $service, PremiumBonusService $premium, TelegramLinkRepository $telegram, TelegramLinkService $telegramService, PlayerVisibilityMaps $visibilityMaps, SettingsPagePresenter $pages): View|JsonResponse
    {
        if ($request->session()->has('reload_game_after_settings')) {
            $request->session()->keep('message');
        }

        $data = [
            'tab' => 'game', 'gameSettings' => $service->get($request->user()->id),
            'autoLootAvailable' => $premium->canAutoLoot($request->user()->id),
            'telegramAccount' => $telegram->forUser(userId: $request->user()->id),
            'telegramAvailable' => $telegramService->available(),
            'visibilityMaps' => $visibilityMaps->options(),
            'magicSkills' => $this->activeMagicSkills($request),
        ];

        if ($request->boolean('plain') && ! $request->expectsJson()) {
            return view('interface::settings', $data);
        }

        $page = $pages->game($data);

        return $request->expectsJson()
            ? response()->json($page, headers: ['Cache-Control' => 'no-store'])
            : view('interface::settings-vue', compact('page'));
    }

    /** @return list<array{id: int, name: string}> изученные боевые заклинания игрока для назначения клавиш */
    private function activeMagicSkills(Request $request): array
    {
        $player = $request->user()->player;
        if ($player === null) {
            return [];
        }

        return $player->magicSkills()
            ->where('is_passive', false)
            ->get()
            // Только боевые заклинания: баффы и исцеление в бою не выводятся (см. страницу магии).
            ->reject(static fn ($skill): bool => $skill->isBuffSkill())
            ->map(static fn ($skill): array => ['id' => (int) $skill->id, 'name' => (string) $skill->name])
            ->values()
            ->all();
    }

    public function update(UpdateGameSettingsRequest $request, GameSettingsService $service): JsonResponse|RedirectResponse
    {
        $settings = $service->update(userId: $request->user()->id, values: $request->validated());
        $request->session()->put('language', $settings['language']);
        $message = __('ui.settings_saved', [], $settings['language']);
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'success' => true,
                'settings' => $settings,
                'message' => $message,
                'reload' => true,
            ], headers: ['Cache-Control' => 'no-store']);
        }

        return redirect()
            ->route('settings', $request->boolean('plain') ? ['plain' => 1] : [])
            ->with('message', $message)
            ->with('reload_game_after_settings', true);
    }

    /** Шестерёнка на карте: скрыть/показать других игроков на текущей карте. */
    public function updateMapPlayers(UpdateMapPlayersRequest $request, GameSettingsService $service): JsonResponse
    {
        $mapId = (int) $request->validated('map_id');
        $hidden = (bool) $request->validated('hidden');
        $settings = $service->setMapPlayersHidden(userId: $request->user()->id, mapId: $mapId, hidden: $hidden);

        return response()->json([
            'ok' => true,
            'map_id' => $mapId,
            'hidden' => in_array($mapId, $settings['hidden_players_maps'], true),
            'message' => __('ui.settings_saved'),
        ]);
    }
}
