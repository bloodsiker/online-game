<?php

declare(strict_types=1);

namespace App\Modules\Structure\Prison\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Prison\Application\Services\DetentionService;
use App\Modules\Structure\Prison\Infrastructure\Persistence\Models\PlayerDetention;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PrisonController extends Controller
{
    public function index(int $id, Request $request, DetentionService $detentionService): View|RedirectResponse
    {
        $structure = Structure::query()->where('type', Structure::TYPE_PRISON)->findOrFail($id);
        $user = $request->user();
        $detentionService->releaseIfExpired($user);
        $activeDetention = $detentionService->activeFor($user);

        if ($activeDetention !== null && (int) $activeDetention->prison_structure_id !== $structure->id) {
            return redirect()->route('prison.index', ['id' => $activeDetention->prison_structure_id]);
        }

        if ($activeDetention === null && (int) $structure->location_id !== (int) $user->location_id) {
            return redirect()->route('location');
        }

        $detainees = PlayerDetention::query()
            ->with(['user.player', 'user.clanMembership.clan'])
            ->where('prison_structure_id', $structure->id)
            ->active()
            ->latest('starts_at')
            ->get();

        if ($request->boolean('plain')) {
            return view('prison::index', compact('structure', 'detainees', 'activeDetention'));
        }

        return view('game-pages.vue', [
            'title' => $structure->name,
            'entry' => 'resources/js/prison/app.js',
            'payload' => [
                'name' => $structure->name,
                'image' => $structure->image ?: asset('data/canvas/ui/dungeon.webp'),
                'description' => $structure->description,
                'serverTime' => now()->timestamp,
                'message' => session('message'),
                'locationUrl' => route('location'),
                'buyoutUrl' => route('prison.buyout', ['id' => $structure->id]),
                'detention' => $activeDetention ? [
                    'startsAt' => $activeDetention->starts_at->timestamp,
                    'releaseAt' => $activeDetention->release_at?->timestamp,
                    'label' => $activeDetention->releaseLabel(),
                    'money' => (int) $activeDetention->fine_money,
                    'diamond' => (float) $activeDetention->fine_diamond,
                ] : null,
                'detainees' => $detainees->map(function (PlayerDetention $detention): array {
                    $user = $detention->user;
                    $clan = $user?->clanMembership?->clan;

                    return [
                        'id' => $detention->id,
                        'name' => $user?->name ?? $detention->user_name,
                        'level' => $user?->player?->lvl,
                        'reason' => $detention->reason,
                        'release' => $detention->releaseLabel(),
                        'infoUrl' => $user ? route('info.user', ['id' => $user->id]) : null,
                        'clan' => $clan?->icon ? [
                            'name' => $clan->name,
                            'icon' => Storage::disk('public')->url($clan->icon),
                            'url' => route('clan.public', ['clan' => $clan->id]),
                        ] : null,
                    ];
                })->values()->all(),
            ],
        ]);
    }

    public function buyOut(int $id, Request $request, DetentionService $detentionService): RedirectResponse|JsonResponse
    {
        if ($detentionService->releaseIfExpired($request->user())) {
            return $this->released($request, 'Срок заключения завершился — вы освобождены.');
        }

        $amounts = $detentionService->buyOut($request->user(), $id);
        $paid = [];
        if ($amounts['money'] > 0) {
            $paid[] = number_format($amounts['money'], 0, '', ' ').' монет';
        }
        if ($amounts['diamond'] > 0) {
            $paid[] = number_format($amounts['diamond'], 2, '.', ' ').' бриллиантов';
        }

        $wallet = $request->user()->fresh();
        $request->session()->flash('wallet_money', (int) $wallet->money);
        $request->session()->flash('wallet_diamond', (float) $wallet->diamond);

        return $this->released($request, 'Вы выкупили свободу за '.implode(' и ', $paid).'.');
    }

    private function released(Request $request, string $message): RedirectResponse|JsonResponse
    {
        $request->session()->flash('message', $message);

        return $request->expectsJson()
            ? response()->json(['nextUrl' => route('location')], 200, ['Cache-Control' => 'no-store'])
            : redirect()->route('location');
    }
}
