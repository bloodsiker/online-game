<?php

declare(strict_types=1);

namespace App\Modules\Gift\Presentation\Http;

use App\Modules\Gift\Application\ItemTooltip\GiftTooltipStrategy;
use App\Modules\Gift\Application\UseCases\SendGift;
use App\Modules\Gift\Domain\Contracts\PlayerGiftRepository;
use App\Modules\Gift\Presentation\Http\Requests\SendGiftRequest;
use App\Modules\Gift\Presentation\ViewData\GiftsPageData;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GiftController
{
    public function send(SendGiftRequest $request, SendGift $sendGift): JsonResponse
    {
        $result = $sendGift->execute(
            sender: $request->user(),
            backpackId: (int) $request->validated('backpack_id'),
            recipientName: (string) $request->validated('recipient'),
            message: $request->validated('message'),
            isAnonymous: $request->boolean('anonymous'),
        );

        return response()->json([
            'ok' => $result->ok,
            'message' => $result->message,
            'remaining' => $result->remainingCount,
        ], $result->ok ? 200 : 422);
    }

    /** Все подарки игрока — публичная страница, как и его информация. */
    public function index(Request $request, int $id, PlayerGiftRepository $gifts, ItemTooltipCollector $tooltips, GiftsPageData $viewData): View|JsonResponse
    {
        $user = User::query()->without('player')->select(['id', 'name'])->findOrFail($id);
        $giftsPage = $gifts->paginateFor((int) $user->id, 40);
        $tooltips->collectFrom(new GiftTooltipStrategy($giftsPage->items()));
        $page = $viewData->make($user, $giftsPage, $tooltips->all());
        if ($request->expectsJson()) {
            return response()->json($page);
        }

        return view('gift::index', [
            'user' => $user,
            'page' => $page,
            'itemTooltipScript' => $tooltips->renderScript(),
        ]);
    }
}
