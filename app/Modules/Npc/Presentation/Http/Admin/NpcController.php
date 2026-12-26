<?php

declare(strict_types=1);

namespace App\Modules\Npc\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\Map;
use App\Modules\Npc\Application\Services\NpcMovementService;
use App\Modules\Npc\Infrastructure\Persistence\Models\Npc;
use App\Modules\Npc\Infrastructure\Persistence\Models\NpcDialogueNode;
use App\Modules\Npc\Infrastructure\Persistence\Models\NpcDialogueOption;
use App\Modules\Share\Application\Services\ContentTranslationEditor;
use App\Services\Media\AdminImageStorage;
use Illuminate\Http\Request;

class NpcController extends Controller
{
    private readonly AdminImageStorage $imageStorage;

    public function __construct(?AdminImageStorage $imageStorage = null)
    {
        $this->imageStorage = $imageStorage ?? new AdminImageStorage;
    }

    public function list()
    {
        $list = Npc::with('location')->orderByDesc('id')->get();

        return view('admin.npc.list', compact('list'));
    }

    public function dialogues()
    {
        $list = Npc::with('location')
            ->withCount([
                'dialogueNodes',
                'dialogueNodes as active_dialogue_nodes_count' => static fn ($query) => $query->where('is_active', true),
            ])
            ->orderBy('id')
            ->get();

        return view('admin.npc.dialogues', compact('list'));
    }

    public function create(Request $request): mixed
    {
        if ($request->isMethod('POST')) {
            $npc = new Npc;
            $this->fillNpc($npc, $request);
            $npc->save();

            return redirect()->route('admin.npc.info', $npc->id)
                ->with('success', 'НПС создан.');
        }

        return view('admin.npc.create');
    }

    public function info(Request $request, Npc $npc): mixed
    {
        if ($request->isMethod('POST')) {
            $this->fillNpc($npc, $request);
            $npc->save();

            return redirect()->back()->with('success', 'Сохранено.');
        }

        $npc->load(['dialogueNodes.options.toNode', 'startQuests', 'completeQuests', 'movement.map']);
        $locationIds = old('location_ids', $npc->movement?->location_ids ?? []);
        $movementLocations = Location::query()
            ->whereIn('id', is_array($locationIds) ? $locationIds : [])
            ->get(['id', 'name']);
        $movementMap = Map::query()->find((int) old('map_id', $npc->movement?->map_id));

        return view('admin.npc.info', compact('npc', 'movementLocations', 'movementMap'));
    }

    public function saveMovement(Request $request, Npc $npc, NpcMovementService $movement): mixed
    {
        $movement->configure($npc, $request->only(['enabled', 'mode', 'map_id', 'location_ids', 'interval_minutes']));

        return redirect()->route('admin.npc.info', $npc->id)->with('success', 'Настройки перемещения сохранены.');
    }

    public function addDialogueNode(Request $request, Npc $npc): mixed
    {
        $node = new NpcDialogueNode;
        $data = $this->validateDialogueNode($request, $node);
        $data['npc_id'] = $npc->id;
        $data['is_start'] = $request->boolean('is_start') || ! $npc->dialogueNodes()->exists();
        $data['is_active'] = $request->boolean('is_active');

        if ($data['is_start']) {
            $npc->dialogueNodes()->update(['is_start' => false]);
        }

        $node->fill($data)->save();

        return redirect()->route('admin.npc.info', $npc->id)->with('success', 'Ветка диалога добавлена.');
    }

    public function updateDialogueNode(Request $request, Npc $npc, NpcDialogueNode $node): mixed
    {
        $this->ensureNodeBelongsToNpc($npc, $node);

        $data = $this->validateDialogueNode($request, $node);
        $data['is_start'] = $request->boolean('is_start');
        $data['is_active'] = $request->boolean('is_active');

        if ($data['is_start']) {
            $npc->dialogueNodes()->where('id', '!=', $node->id)->update(['is_start' => false]);
        }

        $node->update($data);

        return redirect()->route('admin.npc.info', $npc->id)->with('success', 'Ветка диалога сохранена.');
    }

    public function deleteDialogueNode(Npc $npc, NpcDialogueNode $node): mixed
    {
        $this->ensureNodeBelongsToNpc($npc, $node);

        $hasIncomingOptions = NpcDialogueOption::where('to_node_id', $node->id)->exists();
        if ($hasIncomingOptions) {
            return redirect()->route('admin.npc.info', $npc->id)
                ->with('error', 'Нельзя удалить ветку, пока на нее ведут кнопки.');
        }

        $wasStart = $node->is_start;
        $node->delete();

        if ($wasStart) {
            $nextNode = $npc->dialogueNodes()->orderBy('sort_order')->orderBy('id')->first();
            if ($nextNode) {
                $nextNode->update(['is_start' => true]);
            }
        }

        return redirect()->route('admin.npc.info', $npc->id)->with('success', 'Ветка диалога удалена.');
    }

    public function addDialogueOption(Request $request, Npc $npc, NpcDialogueNode $node): mixed
    {
        $this->ensureNodeBelongsToNpc($npc, $node);
        $option = new NpcDialogueOption;
        $data = $this->validateDialogueOption($request, $npc, $option);
        $data['npc_dialogue_node_id'] = $node->id;
        $data['is_active'] = $request->boolean('is_active');

        $option->fill($data)->save();

        return redirect()->route('admin.npc.info', $npc->id)->with('success', 'Кнопка диалога добавлена.');
    }

    public function updateDialogueOption(Request $request, Npc $npc, NpcDialogueNode $node, NpcDialogueOption $option): mixed
    {
        $this->ensureNodeBelongsToNpc($npc, $node);
        if ((int) $option->npc_dialogue_node_id !== (int) $node->id) {
            abort(404);
        }

        $data = $this->validateDialogueOption($request, $npc, $option);
        $data['is_active'] = $request->boolean('is_active');
        $option->update($data);

        return redirect()->route('admin.npc.info', $npc->id)->with('success', 'Кнопка диалога сохранена.');
    }

    public function deleteDialogueOption(Npc $npc, NpcDialogueNode $node, NpcDialogueOption $option): mixed
    {
        $this->ensureNodeBelongsToNpc($npc, $node);
        if ((int) $option->npc_dialogue_node_id !== (int) $node->id) {
            abort(404);
        }

        $option->delete();

        return redirect()->route('admin.npc.info', $npc->id)->with('success', 'Кнопка диалога удалена.');
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function fillNpc(Npc $npc, Request $request): void
    {
        app(ContentTranslationEditor::class)->fill($npc, $request);
        $npc->location_id = $request->input('location_id') ?: null;
        $npc->hide_location = (bool) $request->input('hide_location', false);
        $npc->is_active = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $oldImage = $npc->getRawOriginal('image');
            $npc->image = $this->imageStorage->storeOnPublicDisk($request->file('image'), 'npc');
            $this->deleteStorageImage($oldImage);
        } elseif ($request->boolean('delete_image')) {
            $this->deleteStorageImage($npc->getRawOriginal('image'));
            $npc->image = null;
        }

        if ($request->hasFile('thumbnail')) {
            $oldThumbnail = $npc->getRawOriginal('thumbnail');
            $npc->thumbnail = $this->imageStorage->storeOnPublicDisk($request->file('thumbnail'), 'npc/thumbnails');
            $this->deleteStorageImage($oldThumbnail);
        } elseif ($request->boolean('delete_thumbnail')) {
            $this->deleteStorageImage($npc->getRawOriginal('thumbnail'));
            $npc->thumbnail = null;
        }
    }

    /**
     * @return array{title: string, description: string, sort_order: int}
     */
    private function validateDialogueNode(Request $request, NpcDialogueNode $node): array
    {
        app(ContentTranslationEditor::class)->fill($node, $request, ['title', 'description'], ['title', 'description']);
        $data = $request->validate([
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['title'] = $node->getTranslations('title');
        $data['description'] = $node->getTranslations('description');

        return $data;
    }

    /**
     * @return array{button_text: string, to_node_id: int, sort_order: int}
     */
    private function validateDialogueOption(Request $request, Npc $npc, NpcDialogueOption $option): array
    {
        app(ContentTranslationEditor::class)->fill($option, $request, ['button_text'], ['button_text']);
        $data = $request->validate([
            'to_node_id' => ['required', 'integer'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        $targetExists = $npc->dialogueNodes()->whereKey((int) $data['to_node_id'])->exists();
        if (! $targetExists) {
            abort(422, 'Целевая ветка диалога не принадлежит этому НПС.');
        }

        $data['to_node_id'] = (int) $data['to_node_id'];
        $data['button_text'] = $option->getTranslations('button_text');

        return $data;
    }

    private function ensureNodeBelongsToNpc(Npc $npc, NpcDialogueNode $node): void
    {
        if ((int) $node->npc_id !== (int) $npc->id) {
            abort(404);
        }
    }
}
