<?php

declare(strict_types=1);

namespace App\Modules\Backpack\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Backpack\Application\UseCases\GetBackpack;
use App\Modules\Backpack\Application\UseCases\UpdateOrder;
use App\Modules\Backpack\Presentation\ViewData\BackpackPageData;
use App\Modules\Backpack\Presentation\ViewData\EquipmentPageData;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BackpackController extends Controller
{
    public function __construct(
        private readonly GetBackpack $getBackpack,
        private readonly UpdateOrder $updateOrder,
        private readonly PlayerStatService $statService,
    ) {}

    public function index(): View
    {
        return view('backpack::index');
    }

    public function equip(Request $request, EquipmentPageData $viewData): View|JsonResponse
    {
        $user = Auth::user();
        $page = $viewData->make($user);
        $page['hpMp'] = $this->buildHpMp($user);

        return $this->page($request, 'equip', $page);
    }

    public function bag(Request $request, BackpackPageData $viewData): View|JsonResponse
    {
        $page = $viewData->make($this->getBackpack->execute(Auth::user(), [
            'sid' => $request->input('sid'),
            'group' => $request->input('group', 'main'),
        ]));

        return $this->page($request, 'bag', $page);
    }

    private function page(Request $request, string $view, array $page): View|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json($page, headers: ['Cache-Control' => 'no-store'])
            : view('backpack::'.$view, ['page' => $page + [
                'flash' => $request->session()->only(['message', 'hotbar_refresh', 'equip_changed']),
            ]]);
    }

    /**
     * HP/MP с учётом бонусов экипировки (в т.ч. камней и рун) — рассылается
     * во «character-frame» после действий со снаряжением, иначе хиро-фрейм
     * показывает устаревшие значения до перезагрузки страницы.
     *
     * @return array{hp: array{current: int, max: int}, mp: array{current: int, max: int}}
     */
    private function buildHpMp(User $user): array
    {
        $player = $user->player;
        $sheet = $this->statService->resolve($player);

        return [
            'hp' => ['current' => $player->hp_now, 'max' => $sheet->getHpMax()],
            'mp' => ['current' => $player->mp_now, 'max' => $sheet->getMpMax()],
        ];
    }

    public function updateOrder(Request $request): JsonResponse
    {
        $this->updateOrder->execute(Auth::id(), $request->input('ids', []));

        return response()->json(['status' => 'success']);
    }
}
