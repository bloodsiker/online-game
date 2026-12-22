<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Structure\Blacksmith\Application\DTOs\BlacksmithActionResultDTO;
use App\Modules\Structure\Blacksmith\Application\UseCases\GetElementsPage;
use App\Modules\Structure\Blacksmith\Application\UseCases\InfuseElement;
use App\Modules\Structure\Blacksmith\Application\UseCases\ResetElement;
use App\Modules\Structure\Blacksmith\Presentation\Services\BlacksmithPagePresenter;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ElementController extends Controller
{
    public function __construct(
        private readonly GetElementsPage $getElementsPage,
        private readonly InfuseElement $infuseElement,
        private readonly ResetElement $resetElement,
        private readonly BlacksmithPagePresenter $pages,
    ) {}

    public function index(int $id): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        $page = $this->getElementsPage->execute($user, $id);

        return $this->pages->respond('blacksmith::elements', [
            'blacksmith' => $page->blacksmith,
            'user' => $user,
            'items' => $page->items,
            'stones' => $page->stones,
            'itemTooltipScript' => $page->itemTooltipScript,
            'tooltips' => $page->tooltips,
        ]);
    }

    public function infuse(Request $request, int $id): mixed
    {
        $request->validate(['item_id' => 'required|integer', 'stone_id' => 'required|integer']);
        /** @var User $user */
        $user = Auth::user();

        return $this->respond($request, $id, $this->infuseElement->execute($user, $request->integer('item_id'), $request->integer('stone_id')));
    }

    public function reset(Request $request, int $id): mixed
    {
        $request->validate(['item_id' => 'required|integer']);
        /** @var User $user */
        $user = Auth::user();

        return $this->respond($request, $id, $this->resetElement->execute($user, $request->integer('item_id')));
    }

    private function respond(Request $request, int $id, BlacksmithActionResultDTO $result): mixed
    {
        if ($request->expectsJson()) {
            return $this->pages->result($result);
        }
        session()->flash('message', $result->message);

        return redirect()->route('blacksmith.elements', ['id' => $id]);
    }
}
