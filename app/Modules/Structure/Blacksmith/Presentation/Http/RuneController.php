<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Structure\Blacksmith\Application\DTOs\RuneActionDTO;
use App\Modules\Structure\Blacksmith\Application\UseCases\GetRunesPage;
use App\Modules\Structure\Blacksmith\Application\UseCases\ImbueRune;
use App\Modules\Structure\Blacksmith\Application\UseCases\OpenRuneSlot;
use App\Modules\Structure\Blacksmith\Application\UseCases\RemoveRune;
use App\Modules\Structure\Blacksmith\Application\UseCases\RerollRune;
use App\Modules\Structure\Blacksmith\Presentation\Services\BlacksmithPagePresenter;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RuneController extends Controller
{
    public function __construct(
        private readonly GetRunesPage $getRunesPage,
        private readonly ImbueRune $imbueRune,
        private readonly RemoveRune $removeRune,
        private readonly RerollRune $rerollRune,
        private readonly OpenRuneSlot $openRuneSlot,
        private readonly PlayerStatService $statService,
        private readonly BlacksmithPagePresenter $pages,
    ) {}

    public function index(Request $request, int $id): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        $page = $this->getRunesPage->execute($user, $id);

        $player = $user->player;
        $sheet = $this->statService->resolve($player);
        $hpMp = [
            'hp' => ['current' => $player->hp_now, 'max' => $sheet->getHpMax()],
            'mp' => ['current' => $player->mp_now, 'max' => $sheet->getMpMax()],
        ];

        return $this->pages->respond('blacksmith::runes', [
            'blacksmith' => $page->blacksmith,
            'user' => $user,
            'items' => $page->items,
            'runes' => $page->runes,
            'runeKeys' => $page->runeKeys,
            'itemTooltipScript' => $page->itemTooltipScript,
            'tooltips' => $page->tooltips,
            'hpMp' => $hpMp,
        ]);
    }

    public function imbue(Request $request, int $id): mixed
    {
        $user = Auth::user();
        $request->validate([
            'item_id' => 'required|integer',
            'rune_id' => 'required|integer',
            'slot_index' => 'required|integer|min:0|max:2',
            'risk_mode' => 'nullable|boolean',
        ]);

        $result = $this->imbueRune->execute(new RuneActionDTO(
            user: $user,
            itemId: $request->integer('item_id'),
            runeId: $request->integer('rune_id'),
            slotIndex: $request->integer('slot_index'),
            riskMode: (bool) $request->input('risk_mode', false),
        ));

        if ($request->expectsJson()) {
            return $this->pages->result($result);
        }

        session()->flash('message', $result->message);
        session()->flash('rune_success', $result->success);

        return redirect()->route('blacksmith.runes', ['id' => $id]);
    }

    public function removeRune(Request $request, int $id): mixed
    {
        $user = Auth::user();
        $request->validate([
            'item_id' => 'required|integer',
            'slot_index' => 'required|integer|min:0|max:2',
        ]);

        $result = $this->removeRune->execute(new RuneActionDTO(
            user: $user,
            itemId: $request->integer('item_id'),
            slotIndex: $request->integer('slot_index'),
        ));

        if ($request->expectsJson()) {
            return $this->pages->result($result);
        }

        session()->flash('message', $result->message);
        session()->flash('rune_success', $result->success);

        return redirect()->route('blacksmith.runes', ['id' => $id]);
    }

    public function reroll(Request $request, int $id): mixed
    {
        $user = Auth::user();
        $request->validate([
            'item_id' => 'required|integer',
            'slot_index' => 'required|integer|min:0|max:2',
            'locked_indices' => 'nullable|array',
            'locked_indices.*' => 'integer|min:0|max:4',
        ]);

        $result = $this->rerollRune->execute(new RuneActionDTO(
            user: $user,
            itemId: $request->integer('item_id'),
            slotIndex: $request->integer('slot_index'),
            lockedIndices: array_map('intval', $request->input('locked_indices', [])),
        ));

        if ($request->expectsJson()) {
            return $this->pages->result($result);
        }

        session()->flash('message', $result->message);
        session()->flash('rune_success', $result->success);

        return redirect()->route('blacksmith.runes', ['id' => $id]);
    }

    public function openSlot(Request $request, int $id): mixed
    {
        $user = Auth::user();
        $request->validate([
            'item_id' => 'required|integer',
            'key_id' => 'required|integer',
        ]);

        $result = $this->openRuneSlot->execute(new RuneActionDTO(
            user: $user,
            itemId: $request->integer('item_id'),
            keyId: $request->integer('key_id'),
        ));

        if ($request->expectsJson()) {
            return $this->pages->result($result);
        }

        session()->flash('message', $result->message);
        session()->flash('rune_success', $result->success);

        return redirect()->route('blacksmith.runes', ['id' => $id]);
    }
}
