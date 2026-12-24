<?php

declare(strict_types=1);

namespace App\Modules\MagicSkill\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\MagicSkill\Application\UseCases\GetMageTrainerPage;
use App\Modules\MagicSkill\Application\UseCases\GetMagicSkillPage;
use App\Modules\MagicSkill\Application\UseCases\LearnMagicSkillFromBook;
use App\Modules\MagicSkill\Application\UseCases\UpdateEquippedMagicSkills;
use App\Modules\MagicSkill\Application\UseCases\UpdateMagicSkillOrder;
use App\Modules\MagicSkill\Application\UseCases\UseMagicSkill;
use App\Modules\MagicSkill\Infrastructure\Persistence\Models\MagicSkill;
use App\Modules\MagicSkill\Presentation\ViewData\MageTrainerPageData;
use App\Modules\MagicSkill\Presentation\ViewData\MagicSkillPageData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MagicSkillController extends Controller
{
    public function __construct(
        private readonly GetMagicSkillPage $getMagicSkillPage,
        private readonly UpdateEquippedMagicSkills $updateEquippedMagicSkills,
        private readonly UpdateMagicSkillOrder $updateMagicSkillOrder,
        private readonly UseMagicSkill $useMagicSkill,
        private readonly LearnMagicSkillFromBook $learnMagicSkillFromBook,
        private readonly GetMageTrainerPage $getMageTrainerPage,
    ) {}

    public function index(Request $request, MagicSkillPageData $viewData)
    {
        $page = $this->getMagicSkillPage->execute(
            Auth::user(),
            (string) $request->input('group', 'magic_skill'),
        );

        return view('magic-skill::index', [
            'page' => $page,
            'skillPage' => $viewData->make($page),
        ]);
    }

    public function info(MagicSkill $skill): mixed
    {
        $skill->load(['requirements.skill', 'skillEffects']);

        return view('magic-skill::info', compact('skill'));
    }

    public function updateSkill(Request $request): JsonResponse
    {
        $result = $this->updateEquippedMagicSkills->execute(
            Auth::user(),
            $request->input('skills', []),
        );

        return response()->json($result->toArray(), $result->httpCode);
    }

    public function updateOrder(Request $request): JsonResponse
    {
        $result = $this->updateMagicSkillOrder->execute(
            Auth::user(),
            $request->input('ids', []),
        );

        return response()->json($result->toArray(), $result->httpCode);
    }

    public function useSkill(Request $request, int $skill): JsonResponse
    {
        $result = $this->useMagicSkill->execute(
            Auth::user(),
            $skill,
            $request->integer('target_player_id') ?: null,
        );

        $payload = $result->toArray();
        // Лог заклинания — HTML с метками перевода боевого лога; панель показывает его как HTML.
        if (isset($payload['message']) && is_string($payload['message'])) {
            $payload['message'] = BattleLogTranslator::render($payload['message']);
        }

        return response()->json($payload, $result->httpCode);
    }

    public function learnFromBook(int $item): JsonResponse
    {
        $result = $this->learnMagicSkillFromBook->execute(Auth::user(), $item);

        return response()->json($result->toArray(), $result->httpCode);
    }

    public function trainer(Request $request, int $id, MageTrainerPageData $viewData): mixed
    {
        $data = $this->getMageTrainerPage->execute(Auth::user(), $id);
        $page = $viewData->make($data);

        return $request->expectsJson()
            ? response()->json($page)
            : view('magic-skill::trainer', ['page' => $page]);
    }
}
