<?php

declare(strict_types=1);

namespace App\Modules\Trade\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use App\Modules\Trade\Application\Services\TradeService;
use App\Modules\Trade\Presentation\ViewData\TradePagePayload;
use Illuminate\Http\Request;

class TradeController extends Controller
{
    public function show(Request $request, int $post, TradeService $service, TradePagePayload $payload, ItemTooltipCollector $tooltips)
    {
        $page = $service->page($request->user(), $post);
        $tab = $request->query('tab') === 'sale' ? 'sale' : 'purchase';
        $tradePage = $payload->build($page, $tab);
        $visibleItems = $page['items']->only(array_column($tradePage['items'], 'itemId'));
        $tradePage['tooltips'] = $tooltips->collectFrom(new ShareItemTooltipStrategy($visibleItems))->all();

        if ($request->expectsJson()) {
            return response()->json($tradePage)->header('Cache-Control', 'no-store, private');
        }

        return view('trade::index', ['post' => $page['post'], 'tradePage' => $tradePage]);
    }

    public function act(Request $request, int $post, string $action, TradeService $service)
    {
        $data = $request->validate([
            'request_key' => ['required', 'uuid'],
            'trade_good_id' => [$action === 'license' ? 'nullable' : 'required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'tab' => ['nullable', 'in:purchase,sale'],
        ]);
        $result = $service->act($request->user(), $post, $action,
            $action === 'license' ? null : (int) $data['trade_good_id'],
            $action === 'license' ? 1 : (int) $data['quantity'], $data['request_key']);

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        return redirect()->route('trade.show', [
            'post' => $post,
            'tab' => $action === 'sale' ? 'sale' : ($action === 'license' ? ($data['tab'] ?? 'purchase') : 'purchase'),
        ])->with('trade_result', $result);
    }
}
