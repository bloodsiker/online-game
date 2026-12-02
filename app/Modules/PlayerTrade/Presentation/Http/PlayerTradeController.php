<?php

declare(strict_types=1);

namespace App\Modules\PlayerTrade\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ItemModelTooltipStrategy;
use App\Modules\PlayerTrade\Application\Services\PlayerTradeService;
use App\Modules\PlayerTrade\Presentation\ViewData\PlayerTradePagePayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class PlayerTradeController extends Controller
{
    public function tooltip(Request $request, string $uuid, int $item, PlayerTradeService $service, ItemTooltipCollector $collector): JsonResponse
    {
        $instance = $service->itemForTooltip($request->user(), $uuid, $item);
        $collector->collectFrom(new ItemModelTooltipStrategy([$instance]));

        return response()->json(['tooltip' => $collector->all()[$instance->id]]);
    }

    public function invite(Request $request, int $user, PlayerTradeService $service): JsonResponse
    {
        try {
            $trade = $service->invite($request->user(), $user);

            return response()->json([
                'ok' => true,
                'message' => __('Предложение торговли отправлено.'),
                'url' => route('player-trade.show', $trade->uuid),
            ]);
        } catch (RuntimeException $exception) {
            return response()->json(['ok' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function show(Request $request, string $uuid, PlayerTradeService $service, PlayerTradePagePayload $payload): View|JsonResponse
    {
        try {
            $page = $service->page($request->user(), $uuid);

            if ($request->boolean('plain') && ! $request->expectsJson()) {
                return view('player-trade::show', $page);
            }
            $page = $payload->page($page);

            return $request->expectsJson() ? response()->json($page) : view('player-trade::vue-page', compact('page'));
        } catch (RuntimeException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            abort(403, $exception->getMessage());
        }
    }

    public function accept(Request $request, string $uuid, PlayerTradeService $service): JsonResponse
    {
        try {
            $trade = $service->accept($request->user(), $uuid);

            return response()->json([
                'message' => __('Торговля началась.'),
                'url' => route('player-trade.show', $trade->uuid),
            ]);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function decline(Request $request, string $uuid, PlayerTradeService $service): JsonResponse
    {
        try {
            $service->decline($request->user(), $uuid);

            return response()->json(['message' => __('Вы отклонили предложение торговли.')]);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function state(Request $request, string $uuid, PlayerTradeService $service, PlayerTradePagePayload $payload): JsonResponse
    {
        try {
            return response()->json($request->boolean('full')
                ? $payload->state($service->page($request->user(), $uuid))
                : $service->state($request->user(), $uuid));
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function saveOffer(Request $request, string $uuid, PlayerTradeService $service): JsonResponse
    {
        $data = $request->validate([
            'items' => ['array', 'max:100'],
            'items.*.backpack_id' => ['required', 'integer', 'min:1'],
            'items.*.count' => ['required', 'integer', 'min:1'],
            'money' => ['required', 'integer', 'min:0'],
        ]);

        try {
            return response()->json($service->saveOffer($request->user(), $uuid, $data['items'] ?? [], (int) $data['money']));
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function confirm(Request $request, string $uuid, PlayerTradeService $service): JsonResponse
    {
        $data = $request->validate([
            'confirmed' => ['sometimes', 'boolean'],
            'offer_token' => ['sometimes', 'required', 'string', 'size:64', 'regex:/\A[a-f0-9]{64}\z/'],
        ]);

        try {
            return response()->json($service->confirm($request->user(), $uuid, (bool) ($data['confirmed'] ?? true), $data['offer_token'] ?? null));
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function cancel(Request $request, string $uuid, PlayerTradeService $service): JsonResponse
    {
        try {
            $service->cancel($request->user(), $uuid);

            return response()->json(['message' => __('Сделка отменена.')]);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }
}
