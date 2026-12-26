<?php

declare(strict_types=1);

namespace App\Modules\Share\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\Dungeon;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\Map;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Npc\Infrastructure\Persistence\Models\Npc;
use App\Modules\Quest\Infrastructure\Persistence\Models\Quest;
use App\Modules\Reputation\Infrastructure\Persistence\Models\Reputation;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiController extends Controller
{
    public function locations(Request $request): JsonResponse
    {
        $search = $request->input('q', '');
        $dungeonId = $request->input('dungeon_id');
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 20;

        $query = Location::with('map')
            ->when($dungeonId !== null && $dungeonId !== '', function ($q) use ($dungeonId) {
                $q->where('dungeon_id', (int) $dungeonId);
            })
            ->when($search, function ($q) use ($search) {
                $q->where(function ($query) use ($search) {
                    $query->searchTranslations("%{$search}%")
                        ->orWhere('id', is_numeric($search) ? (int) $search : 0);
                });
            })
            ->orderByRaw("CASE WHEN name->>'$.ru' IS NULL OR TRIM(name->>'$.ru') = '' THEN 1 ELSE 0 END")
            ->orderBy('name->ru')
            ->orderBy('id');

        $total = $query->count();
        $results = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return response()->json([
            'results' => $results->map(function (Location $loc): array {
                $locationName = trim((string) $loc->name);
                $locationName = $locationName !== '' ? $locationName : "Локация №{$loc->id}";

                return [
                    'id' => $loc->id,
                    'text' => "[{$loc->id}] {$locationName}".($loc->map ? " ({$loc->map->name})" : ''),
                ];
            }),
            'pagination' => [
                'more' => ($page * $perPage) < $total,
            ],
        ]);
    }

    public function dungeons(Request $request): JsonResponse
    {
        $search = $request->input('q', '');
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 20;

        $query = Dungeon::query()
            ->when($search, function ($q) use ($search) {
                $q->where(function ($query) use ($search) {
                    $query->searchTranslations("%{$search}%")
                        ->orWhere('id', is_numeric($search) ? (int) $search : 0);
                });
            })
            ->orderBy('id');

        $total = $query->count();
        $results = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return response()->json([
            'results' => $results->map(fn (Dungeon $dungeon): array => [
                'id' => $dungeon->id,
                'text' => "[{$dungeon->id}] ".trim((string) $dungeon->name)." ({$dungeon->type->value})",
            ]),
            'pagination' => [
                'more' => ($page * $perPage) < $total,
            ],
        ]);
    }

    public function items(Request $request): JsonResponse
    {
        $search = $request->input('q', '');
        $type = ShareItemType::tryFrom((string) $request->input('type', ''));
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 20;

        $query = ShareItem::when($type !== null, fn ($q) => $q->where('type', $type))
            ->when($search, function ($q) use ($search) {
                $q->searchTranslations("%{$search}%")
                    ->orWhere('id', is_numeric($search) ? (int) $search : 0);
            })
            ->orderBy('name->ru');

        $total = $query->count();
        $results = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return response()->json([
            'results' => $results->map(fn (ShareItem $item) => [
                'id' => $item->id,
                'text' => "[{$item->id}] {$item->name}",
                'image' => $item->image,
                'type' => $item->type->value,
            ]),
            'pagination' => [
                'more' => ($page * $perPage) < $total,
            ],
        ]);
    }

    public function npcs(Request $request): JsonResponse
    {
        $search = $request->input('q', '');
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 20;

        $query = Npc::when($search, function ($q) use ($search) {
            $q->searchTranslations("%{$search}%")
                ->orWhere('id', is_numeric($search) ? (int) $search : 0);
        })
            ->orderBy('name->ru');

        $total = $query->count();
        $results = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return response()->json([
            'results' => $results->map(fn (Npc $npc) => [
                'id' => $npc->id,
                'text' => "[{$npc->id}] {$npc->name}",
                'image' => $npc->image,
            ]),
            'pagination' => ['more' => ($page * $perPage) < $total],
        ]);
    }

    public function monsters(Request $request): JsonResponse
    {
        $search = $request->input('q', '');
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 20;

        $query = Monster::query()
            ->when($search, function ($query) use ($search): void {
                $query->searchTranslations("%{$search}%")
                    ->orWhere('id', is_numeric($search) ? (int) $search : 0);
            })
            ->orderBy('name->ru');

        $total = $query->count();
        $results = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return response()->json([
            'results' => $results->map(fn (Monster $monster) => [
                'id' => $monster->id,
                'text' => "[{$monster->id}] {$monster->name} ({$monster->lvl} ур.)",
                'image' => $monster->image,
            ]),
            'pagination' => ['more' => ($page * $perPage) < $total],
        ]);
    }

    public function reputations(Request $request): JsonResponse
    {
        $search = $request->input('q', '');
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 20;

        $query = Reputation::query()
            ->when($search, function ($query) use ($search): void {
                $query->searchTranslations("%{$search}%")
                    ->orWhere('id', is_numeric($search) ? (int) $search : 0);
            })
            ->orderBy('name->ru');

        $total = $query->count();
        $results = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return response()->json([
            'results' => $results->map(fn (Reputation $reputation) => [
                'id' => $reputation->id,
                'text' => "[{$reputation->id}] {$reputation->name}",
                'image' => resolve_storage_image_url($reputation->icon),
            ]),
            'pagination' => ['more' => ($page * $perPage) < $total],
        ]);
    }

    public function maps(Request $request): JsonResponse
    {
        $search = $request->input('q', '');
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 20;

        $query = Map::when($search, function ($q) use ($search) {
            $q->where(function ($query) use ($search): void {
                $query->searchTranslations("%{$search}%")
                    ->orWhere('id', is_numeric($search) ? (int) $search : 0);
            });
        })
            ->orderBy('name->ru');

        $total = $query->count();
        $results = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return response()->json([
            'results' => $results->map(fn (Map $map) => [
                'id' => $map->id,
                'text' => "[{$map->id}] {$map->name}",
            ]),
            'pagination' => ['more' => ($page * $perPage) < $total],
        ]);
    }

    public function quests(Request $request): JsonResponse
    {
        $search = $request->input('q', '');
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 20;

        $query = Quest::when($search, function ($q) use ($search) {
            $q->where(function ($query) use ($search): void {
                $query->searchTranslations("%{$search}%", ['title'])
                    ->orWhere('id', is_numeric($search) ? (int) $search : 0);
            });
        })
            ->orderBy('id');

        $total = $query->count();
        $results = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return response()->json([
            'results' => $results->map(fn (Quest $quest) => [
                'id' => $quest->id,
                'text' => "[{$quest->id}] {$quest->title}",
            ]),
            'pagination' => ['more' => ($page * $perPage) < $total],
        ]);
    }
}
