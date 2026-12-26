<?php

declare(strict_types=1);

namespace App\Modules\Npc\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Influence\Application\Services\MapInfluenceRequirementService;
use App\Modules\Npc\Application\UseCases\GetNpcInfoPage;
use App\Modules\Npc\Application\UseCases\GetNpcPage;
use App\Modules\Npc\Infrastructure\Persistence\Models\Npc;
use App\Modules\Npc\Infrastructure\Persistence\Models\NpcDialogueNode;
use App\Modules\Npc\Presentation\Services\NpcPagePresenter;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NpcController extends Controller
{
    public function __construct(
        private readonly GetNpcPage $getNpcPage,
        private readonly GetNpcInfoPage $getNpcInfoPage,
        private readonly MapInfluenceRequirementService $influenceRequirements,
        private readonly NpcPagePresenter $pagePresenter,
    ) {}

    public function index(Request $request, int $id)
    {
        /** @var User $user */
        $user = Auth::user();
        $page = $this->getNpcPage->execute($user, $id);

        $data = [
            'npc' => $page->npc,
            'tradePost' => $page->npc->activeTradePost,
            'quests' => $page->quests,
            'questsInProgress' => $page->questsInProgress,
            'questsOnCooldown' => $page->questsOnCooldown,
            'message' => $page->message,
            'messageType' => $page->messageType,
            'player' => $page->player,
            'dialogueStartNode' => $page->dialogueStartNode,
            'reputationShops' => $page->reputationShops,
            'isClanRegistrar' => $page->isClanRegistrar,
            'hasClanMembership' => $page->hasClanMembership,
        ];

        if ($request->boolean('plain') && ! $request->expectsJson()) {
            return view('npc::index', $data);
        }

        $payload = $this->pagePresenter->present($page);
        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return view('npc::vue-index', ['page' => $payload]);
    }

    public function info(string $uuid)
    {
        return view('npc::info', [
            'page' => $this->getNpcInfoPage->execute($uuid),
        ]);
    }

    public function dialogue(Request $request, int $id, ?int $node = null)
    {
        $npc = Npc::findOrFail($id);
        abort_unless($this->influenceRequirements->allowsNpc((int) $request->user()->id, $npc->id), 403, 'Недостаточно влияния для разговора с этим персонажем.');
        $dialogueNode = $node !== null
            ? NpcDialogueNode::where('npc_id', $npc->id)->where('is_active', true)->findOrFail($node)
            : NpcDialogueNode::where('npc_id', $npc->id)
                ->where('is_active', true)
                ->orderByDesc('is_start')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->firstOrFail();

        $dialogueNode->load([
            'activeOptions.toNode' => fn ($query) => $query->where('npc_id', $npc->id),
        ]);

        // Узел, из которого пришли — для кнопки «Назад» (активный, того же НПС)
        $fromId = $request->integer('from') ?: null;
        $backNode = $fromId
            ? NpcDialogueNode::where('npc_id', $npc->id)->where('is_active', true)->find($fromId)
            : null;

        $data = [
            'npc' => $npc,
            'node' => $dialogueNode,
            'backNode' => $backNode,
        ];

        if ($request->boolean('plain')) {
            return view('npc::dialogue', $data);
        }

        $page = [
            'npc' => [
                'id' => $npc->id,
                'name' => (string) $npc->name,
                'image' => ($npc->thumbnail ?: $npc->image) ? asset($npc->thumbnail ?: $npc->image) : null,
                'description' => (string) $npc->description,
                'url' => route('npc', ['id' => $npc->id]),
            ],
            'node' => [
                'id' => $dialogueNode->id,
                'title' => (string) $dialogueNode->title,
                'description' => nl2br(e((string) $dialogueNode->description)),
                'options' => $dialogueNode->activeOptions
                    ->filter(fn ($option) => $option->toNode !== null)
                    ->map(fn ($option) => [
                        'text' => (string) $option->button_text,
                        'url' => route('npc.dialogue', ['id' => $npc->id, 'node' => $option->toNode->id, 'from' => $dialogueNode->id]),
                    ])->values()->all(),
            ],
            'back' => $backNode ? [
                'text' => '« '.__('Назад'),
                'url' => route('npc.dialogue', ['id' => $npc->id, 'node' => $backNode->id]),
            ] : null,
            'labels' => [
                'dialogue' => __('Диалог'),
                'return' => __('Вернуться к НПС'),
                'end' => __('Закончить разговор.'),
            ],
        ];

        if ($request->expectsJson()) {
            return response()->json($page);
        }

        return view('npc::vue-dialogue', compact('page'));
    }
}
