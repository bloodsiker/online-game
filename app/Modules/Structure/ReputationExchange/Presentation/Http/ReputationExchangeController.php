<?php

declare(strict_types=1);

namespace App\Modules\Structure\ReputationExchange\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\ReputationExchange\Application\DTOs\GambleExchangePageDTO;
use App\Modules\Structure\ReputationExchange\Application\DTOs\ReputationExchangePageDTO;
use App\Modules\Structure\ReputationExchange\Application\DTOs\TrophyExchangePageDTO;
use App\Modules\Structure\ReputationExchange\Domain\Services\ReputationExchangeStrategyResolver;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReputationExchangeController extends Controller
{
    public function __construct(
        private readonly ReputationExchangeStrategyResolver $strategyResolver,
        private readonly ItemTooltipCollector $tooltipCollector,
    ) {}

    public function index(int $id): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        $structure = Structure::with('npc')->findOrFail($id);

        if ($user->location_id !== $structure->npc->location_id) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Вы находитесь не в том месте для обмена.'], 422);
            }

            session()->flash('message', 'Вы находитесь не в том месте для обмена.');

            return redirect()->back();
        }

        $strategy = $this->strategyResolver->resolve($structure);

        try {
            $data = $strategy->getPageData($user, $structure);
        } catch (DomainException) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Вы находитесь не в том месте для обмена.'], 422);
            }

            session()->flash('message', 'Вы находитесь не в том месте для обмена.');

            return redirect()->back();
        }

        $page = $data['page'];
        $shareItemIds = $page instanceof ReputationExchangePageDTO
            ? array_column($page->items, 'shareItemId')
            : ($page instanceof GambleExchangePageDTO ? array_column($page->resources, 'shareItemId')
                : ($page instanceof TrophyExchangePageDTO ? array_merge(array_column($page->items, 'shareItemId'), [$page->rewardShareItemId]) : []));

        $shareItems = ShareItem::whereIn('id', $shareItemIds)->get();
        $this->tooltipCollector->collectFrom(new ShareItemTooltipStrategy($shareItems));

        if (request()->expectsJson()) {
            return response()->json($this->pagePayload($page));
        }

        return view($strategy->viewName(), [
            'page' => $page,
            'mode' => $page instanceof GambleExchangePageDTO ? 'gamble' : ($page instanceof TrophyExchangePageDTO ? 'trophy' : 'linear'),
            'actionUrl' => route('reputation_exchange.apply', ['id' => $id]),
            'infoBaseUrl' => url('/item/info/s'),
            'itemTooltipScript' => $this->tooltipCollector->renderScript(),
            'initialMessage' => session('message'),
        ]);
    }

    public function apply(Request $request, int $id): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        $structure = Structure::with('npc')->findOrFail($id);

        if ($user->location_id !== $structure->npc->location_id) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Вы находитесь не в том месте для обмена.'], 422);
            }

            return redirect()->back()->with('message', 'Вы находитесь не в том месте для обмена.');
        }

        $strategy = $this->strategyResolver->resolve($structure);
        $result = $strategy->perform($user, $structure, $request->all());

        if ($request->expectsJson()) {
            $pageData = $strategy->getPageData($user, $structure);

            return response()->json([
                'success' => $result->success,
                'message' => $result->message,
                'received' => $result->received,
                'page' => $this->pagePayload($pageData['page']),
            ]);
        }

        return redirect()->back()->with('message', $result->message);
    }

    private function pagePayload(ReputationExchangePageDTO|GambleExchangePageDTO|TrophyExchangePageDTO $page): array
    {
        return [
            'mode' => $page instanceof GambleExchangePageDTO ? 'gamble' : ($page instanceof TrophyExchangePageDTO ? 'trophy' : 'linear'),
            'page' => json_decode(json_encode($page, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR),
        ];
    }
}
