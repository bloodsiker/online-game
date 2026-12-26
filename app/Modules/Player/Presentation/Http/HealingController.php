<?php

declare(strict_types=1);

namespace App\Modules\Player\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Player\Application\UseCases\HealAtStructure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HealingController extends Controller
{
    public function __construct(
        private readonly PlayerStatService $statService,
        private readonly HealAtStructure $healAtStructure,
    ) {}

    public function index(Request $request, int $id): View|JsonResponse
    {
        [$structure, $resultDto] = $this->healAtStructure->execute((int) $request->user()->id, $id);
        $playerDecorator = $this->statService->resolve($resultDto->player);

        if ($request->expectsJson()) {
            $message = 'Вы подошли к алтарю и, возложив на него руки, почувствовали, как энергия алтаря наполняет вас. Вы восстановили '
                .$resultDto->hpHealed.' единиц здоровья';

            if ($resultDto->mpHealed > 0) {
                $message .= ' и '.$resultDto->mpHealed.' единиц маны';
            }

            return response()->json([
                'message' => $message.'.',
                'hp' => ['current' => $resultDto->player->hp_now, 'max' => $playerDecorator->getHpMax()],
                'mp' => ['current' => $resultDto->player->mp_now, 'max' => $playerDecorator->getMpMax()],
            ]);
        }

        return view('health.heal', ['page' => [
            'healHp' => $resultDto->hpHealed,
            'healMp' => $resultDto->mpHealed,
            'hp' => ['current' => (int) $resultDto->player->hp_now, 'max' => (int) $playerDecorator->getHpMax()],
            'mp' => ['current' => (int) $resultDto->player->mp_now, 'max' => (int) $playerDecorator->getMpMax()],
            'experience' => (float) $resultDto->player->getPercentExp(),
            'lvl' => (int) $resultDto->player->lvl,
            'currentLocationId' => (int) $request->user()->location_id,
            'backUrl' => route('location'),
        ]]);
    }
}
