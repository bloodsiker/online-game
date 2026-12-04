<?php

declare(strict_types=1);

namespace App\Modules\SecretKnowledge\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use App\Modules\SecretKnowledge\Application\Services\SecretKnowledgeService;
use App\Modules\SecretKnowledge\Infrastructure\Persistence\Models\BossKnowledgeManual;
use App\Modules\SecretKnowledge\Presentation\ViewData\SecretKnowledgePage;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class SecretKnowledgeController extends Controller
{
    public function __construct(
        private readonly SecretKnowledgeService $knowledge,
        private readonly ItemTooltipCollector $tooltipCollector,
    ) {}

    public function index(Request $request, int $npc): View|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->knowledge->atNpc($user, $npc), 403);
        $page = $this->knowledge->pageData($user);
        $settings = $this->knowledge->settings();

        // Тултипы при наведении: ворох, пособия и части боссов.
        $this->tooltipCollector->collectFrom(new ShareItemTooltipStrategy(collect([$settings?->bundle])
            ->merge($page['manuals']->pluck('manual'))
            ->merge($page['manuals']->pluck('bossPart'))
            ->filter()
            ->unique('id')
            ->values()));

        $payload = SecretKnowledgePage::make(
            npc: $npc,
            settings: $settings,
            points: $page['points'],
            bundles: $page['bundleCount'],
            manuals: $page['manuals'],
            activeStudy: $this->knowledge->activeStudy($user),
        );

        if ($request->expectsJson()) {
            return response()->json(['page' => $payload, 'tooltips' => $this->tooltipCollector->renderScript()])
                ->header('Cache-Control', 'no-store');
        }

        return view('secret-knowledge::index', [
            'page' => $payload,
            'itemTooltipScript' => $this->tooltipCollector->renderScript(),
        ]);
    }

    public function rules(Request $request, int $npc): View|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->knowledge->atNpc($user, $npc), 403);

        $payload = SecretKnowledgePage::rules($npc, $this->knowledge->settings());

        if ($request->expectsJson()) {
            return response()->json(['page' => $payload])->header('Cache-Control', 'no-store');
        }

        return view('secret-knowledge::index', ['page' => $payload, 'itemTooltipScript' => '']);
    }

    public function startStudy(Request $request, int $npc): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json($this->knowledge->startStudy($user, $npc));
    }

    public function completeStudy(Request $request, int $npc): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:64']]);
        /** @var User $user */
        $user = $request->user();

        return response()->json($this->knowledge->completeStudy($user, $npc, (string) $data['token']));
    }

    public function cancelStudy(Request $request, int $npc): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:64']]);
        /** @var User $user */
        $user = $request->user();
        $this->knowledge->cancelStudy($user, (string) $data['token']);

        return response()->json(['ok' => true, 'message' => __('secret_knowledge.study_cancelled')]);
    }

    public function study(Request $request, int $npc, BossKnowledgeManual $manual): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $studied = $this->knowledge->studyManual($user, $npc, (int) $manual->id);
        $message = __('secret_knowledge.study_result', ['manual' => $studied->manual->name]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'manuals' => $this->knowledge->pageData($user)['manuals']->map(SecretKnowledgePage::manualState(...))->values(),
            ])->header('Cache-Control', 'no-store');
        }

        return redirect()->route('secret_knowledge.index', ['npc' => $npc])
            ->with('message', $message);
    }
}
