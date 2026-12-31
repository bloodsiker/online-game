<?php

declare(strict_types=1);

namespace App\Modules\Location\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Location\Application\DTOs\LocationResultDTO;
use App\Modules\Location\Application\Services\GatheringService;
use App\Modules\Location\Application\Services\MoveCooldown;
use App\Modules\Location\Application\UseCases\GetGatheringPage;
use App\Modules\Location\Application\UseCases\GetLocationPage;
use App\Modules\Location\Application\UseCases\GetMapsPage;
use App\Modules\Location\Application\UseCases\GetTakeItemsPage;
use App\Modules\Location\Application\UseCases\MoveToLocation;
use App\Modules\Location\Application\UseCases\PassThroughGate;
use App\Modules\Location\Presentation\ViewData\LocationLoot;
use App\Modules\Location\Presentation\ViewData\LocationScene;
use App\Modules\Location\Presentation\ViewData\MapsOverview;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use App\Modules\Weather\Application\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LocationController extends Controller
{
    public function __construct(
        private readonly GetLocationPage $getLocationPage,
        private readonly GetGatheringPage $getGatheringPage,
        private readonly GetMapsPage $getMapsPage,
        private readonly MoveToLocation $moveToLocation,
        private readonly GetTakeItemsPage $getTakeItemsPage,
        private readonly PassThroughGate $passThroughGate,
        private readonly GatheringService $gatheringService,
        private readonly MoveCooldown $moveCooldown,
    ) {}

    public function index(Request $request): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        $result = $this->locationFor(user: $user, arrival: $request->boolean('arrival'));

        if ($request->expectsJson()) {
            return response()->json(
                data: $result->page !== null ? LocationScene::fromPage(page: $result->page) : ['reload' => true],
                headers: ['Cache-Control' => 'no-store'],
            );
        }

        if ($result->fight !== null) {
            return redirect()->route('fight', ['id' => $result->fight->battle->id])->with(session()->only(['message']));
        }

        return view('location::index', ['page' => $result->page]);
    }

    public function moveTo(Request $request, string $direction): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        if ($this->moveCooldown->tryAcquire(userId: (int) $user->id, locationId: (int) $user->location_id)) {
            $this->moveToLocation->execute($user, $direction);
        }

        return $this->arrivalResponse(request: $request, user: $user);
    }

    public function passGate(Request $request, int $gateId): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        if ($this->moveCooldown->tryAcquire(userId: (int) $user->id, locationId: (int) $user->location_id)) {
            $this->passThroughGate->execute($user, $gateId);
        }

        return $this->arrivalResponse(request: $request, user: $user);
    }

    private function locationFor(User $user, bool $arrival): LocationResultDTO
    {
        try {
            app(WeatherService::class)->applyOnView((int) $user->id);
        } catch (\Throwable $e) {
            report($e);
        }

        return $this->getLocationPage->execute(user: $user, showAttackNotice: $arrival);
    }

    private function arrivalResponse(Request $request, User $user): mixed
    {
        if (! $request->expectsJson()) {
            return redirect()->route('location', ['arrival' => 1], status: 303);
        }

        $user->refresh();
        $page = $this->locationFor(user: $user, arrival: true)->page;
        if ($page === null) {
            return response()->json(data: ['reload' => true], headers: ['Cache-Control' => 'no-store']);
        }

        return response()->json(data: [
            'scene' => LocationScene::fromPage(page: $page),
            'contextHtml' => view('location::context', ['page' => $page])->render(),
            'message' => session()->pull('message'),
        ], headers: ['Cache-Control' => 'no-store']);
    }

    public function takeItems(Request $request): mixed
    {
        /** @var User $user */
        $user = Auth::user();

        $page = LocationLoot::fromPage(page: $this->getTakeItemsPage->execute($user));

        return $request->expectsJson()
            ? response()->json($page, headers: ['Cache-Control' => 'no-store'])
            : view('location::take_items', ['page' => $page]);
    }

    public function gathering(): mixed
    {
        /** @var User $user */
        $user = Auth::user();

        return view('location::gathering', [
            'page' => $this->getGatheringPage->execute($user),
        ]);
    }

    public function gatheringAvailability(): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        return response()->json($this->gatheringService->availability($user));
    }

    public function gatheringState(): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        return response()->json($this->gatheringService->state($user));
    }

    public function startGathering(int $node): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $result = $this->gatheringService->start($user, $node);

        return response()->json($result->toArray(), $result->httpCode);
    }

    public function completeGathering(): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $result = $this->gatheringService->complete($user);

        return response()->json($result->toArray(), $result->httpCode);
    }

    public function cancelGathering(): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $result = $this->gatheringService->cancel($user);

        return response()->json($result->toArray(), $result->httpCode);
    }

    public function maps(Request $request, MapsOverview $viewData): mixed
    {
        /** @var ?User $user */
        $user = Auth::user();
        $currentMapId = $user?->loadMissing('currentLocation')->currentLocation?->map_id;

        $page = $viewData->make($this->getMapsPage->execute($currentMapId !== null ? (int) $currentMapId : null));

        return $request->expectsJson() ? response()->json($page) : view('location::maps', compact('page'));
    }
}
