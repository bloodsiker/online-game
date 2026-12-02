<?php

declare(strict_types=1);

namespace App\Modules\Festival\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Festival\Application\Services\FestivalService;
use App\Modules\Festival\Presentation\ViewData\FestivalPageData;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class FestivalController extends Controller
{
    public function __construct(
        private readonly FestivalService $festival,
        private readonly FestivalPageData $viewData,
        private readonly ItemTooltipCollector $tooltipCollector,
    ) {}

    public function index(Request $request, int $npc): View|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->festival->atNpc($user, $npc), 403);
        $page = $this->festival->pageData($user);

        $this->tooltipCollector->collectFrom(new ShareItemTooltipStrategy(
            $page['rates']->pluck('item')
                ->push($page['settings']?->coin)
                ->filter()
                ->unique('id')
                ->values()
        ));

        $payload = $this->viewData->make($page, $npc, $this->tooltipCollector->all());

        return $request->expectsJson() ? response()->json($payload) : view('festival::index', ['page' => $payload]);
    }

    public function rules(Request $request, int $npc): View|JsonResponse
    {
        abort_unless($this->festival->atNpc($request->user(), $npc), 403);
        $page = $this->viewData->make(['rates' => $this->festival->stoneRates()], $npc, [], 'rules');

        return $request->expectsJson() ? response()->json($page) : view('festival::index', compact('page'));
    }

    public function register(Request $request, int $npc): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['side' => ['required', 'string', 'max:8']]);
        $this->festival->register($this->user($request), $npc, (string) $data['side']);

        return $this->back($npc, __('festival.registered'));
    }

    public function deposit(Request $request, int $npc): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['share_item_id' => ['required', 'integer'], 'quantity' => ['required', 'integer', 'min:1']]);
        $result = $this->festival->deposit($this->user($request), $npc, (int) $data['share_item_id'], (int) $data['quantity']);
        $message = __('festival.deposited', ['points' => $result['points']]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'modal_image' => $result['item']->image,
                'modal' => __('festival.deposit_modal', [
                    'name' => $result['item']->name,
                    'quantity' => $result['quantity'],
                    'points' => $result['points'],
                    'total' => $result['total'],
                ]),
            ]);
        }

        return $this->back($npc, $message);
    }

    public function claim(Request $request, int $npc): RedirectResponse|JsonResponse
    {
        $coins = $this->festival->claim($this->user($request), $npc);

        return $this->back($npc, __('festival.claimed', ['coins' => $coins]));
    }

    public function exchange(Request $request, int $npc): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['share_item_id' => ['required', 'integer'], 'quantity' => ['required', 'integer', 'min:1']]);
        $result = $this->festival->exchange($this->user($request), $npc, (int) $data['share_item_id'], (int) $data['quantity']);
        $message = __('festival.exchanged', ['coins' => $result['coins']]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'modal_image' => $result['item']->image,
                'modal' => __('festival.exchange_modal', [
                    'name' => $result['item']->name,
                    'quantity' => $result['quantity'],
                    'coins' => $result['coins'],
                    'coin' => $result['coin']->name,
                    'total' => $result['total'],
                ]),
            ]);
        }

        return $this->back($npc, $message);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    private function back(int $npc, string $message): RedirectResponse|JsonResponse
    {
        if (request()->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return redirect()->route('festival.index', ['npc' => $npc])->with('message', $message);
    }
}
