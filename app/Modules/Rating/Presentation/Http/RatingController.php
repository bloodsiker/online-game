<?php

declare(strict_types=1);

namespace App\Modules\Rating\Presentation\Http;

use App\Modules\Rating\Application\UseCases\GetRatingPage;
use App\Modules\Rating\Application\UseCases\SearchRating;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RatingController
{
    public function __construct(
        private readonly GetRatingPage $getRatingPage,
        private readonly SearchRating $searchRating,
    ) {}

    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $data = $this->getRatingPage->execute(
            $user,
            (string) $request->query('type', 'level'),
        );
        if ($request->boolean('plain') && ! $request->expectsJson()) {
            return view('rating::index', $data);
        }

        $page = $data['page'];
        $payload = [
            'kind' => 'rating',
            'rating' => $page,
            'highlight' => $request->string('highlight')->toString() ?: $page->currentUserName,
            'url' => route('rating'),
            'searchUrl' => route('rating.search'),
            'infoBase' => url('/info/u'),
        ];

        return $request->expectsJson() ? response()->json($payload, 200, ['Cache-Control' => 'no-store']) : view('game-pages.vue', [
            'title' => __('Рейтинг'),
            'entry' => 'resources/js/rating/app.js',
            'payload' => $payload,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $result = $this->searchRating->execute(
            (string) $request->input('nick', ''),
            (string) $request->input('type', 'level'),
        );

        if (! $result->ok) {
            return response()->json(['error' => $result->error]);
        }

        return response()->json([
            'page' => $result->page,
            'position' => $result->position,
        ]);
    }
}
