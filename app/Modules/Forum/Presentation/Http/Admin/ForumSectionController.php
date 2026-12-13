<?php

declare(strict_types=1);

namespace App\Modules\Forum\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Forum\Infrastructure\Persistence\Models\ForumSection;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ForumSectionController extends Controller
{
    public function index(): View
    {
        $sections = ForumSection::query()
            ->whereNull('parent_id')
            ->withCount('topics')
            ->with(['allChildren' => fn ($query) => $query->with('parent')->withCount('topics')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('forum::admin.sections.index', compact('sections'));
    }

    public function create(): View
    {
        return $this->form();
    }

    public function store(Request $request): RedirectResponse
    {
        $section = new ForumSection;
        $this->fill($section, $request);
        $section->save();

        return redirect()->route('admin.forum.sections.index')->with('success', 'Категория форума создана.');
    }

    public function edit(ForumSection $section): View
    {
        return $this->form($section);
    }

    public function searchPlayers(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'max:100']]);
        $term = trim($data['q']);
        $players = User::query()
            ->whereNotNull('player_id')
            ->where(function ($query) use ($term): void {
                $query->where('name', 'like', $term.'%');
                if (ctype_digit($term)) {
                    $query->orWhere('id', (int) $term);
                }
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name'])
            ->map(fn (User $user) => ['id' => $user->id, 'text' => $user->name.' (#'.$user->id.')']);

        return response()->json(['results' => $players]);
    }

    public function update(Request $request, ForumSection $section): RedirectResponse
    {
        $this->fill($section, $request);
        $section->save();

        return redirect()->route('admin.forum.sections.index')->with('success', 'Категория форума сохранена.');
    }

    public function destroy(ForumSection $section): RedirectResponse
    {
        if ($section->allChildren()->exists()) {
            return redirect()->back()->with('error', 'Сначала удалите вложенные категории.');
        }

        if ($section->topics()->exists()) {
            return redirect()->back()->with('error', 'Нельзя удалить категорию, в которой есть темы.');
        }

        $section->delete();

        return redirect()->route('admin.forum.sections.index')->with('success', 'Категория форума удалена.');
    }

    private function fill(ForumSection $section, Request $request): void
    {
        $data = $request->validate([
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('forum_sections', 'id')->where(fn ($query) => $query->whereNull('parent_id')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash:ascii', Rule::unique('forum_sections', 'slug')->ignore($section->id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:32767'],
            'edit_posting_exceptions' => ['sometimes', 'accepted'],
            'posting_exceptions' => ['sometimes', 'array:topics,comments'],
            'posting_exceptions.*' => ['array'],
            'posting_exceptions.*.*' => ['integer', 'min:1', Rule::exists('users', 'id')->whereNotNull('player_id')],
        ]);

        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
        if ($section->exists && $parentId === (int) $section->id) {
            throw ValidationException::withMessages(['parent_id' => 'Категорию нельзя вложить саму в себя.']);
        }

        if ($section->exists && $parentId !== null && $section->allChildren()->exists()) {
            throw ValidationException::withMessages([
                'parent_id' => 'Категорию с подразделами нельзя сделать вложенной.',
            ]);
        }

        $section->fill([
            'parent_id' => $parentId,
            'name' => trim($data['name']),
            'slug' => ($data['slug'] ?? null) ?: $this->uniqueSlug($data['name'], $section),
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
            'allow_topics' => $request->boolean('allow_topics'),
            'allow_comments' => $request->boolean('allow_comments'),
        ]);

        if (isset($data['edit_posting_exceptions']) || isset($data['posting_exceptions'])) {
            $section->posting_exceptions = [
                'topics' => array_values(array_unique(array_map('intval', $data['posting_exceptions']['topics'] ?? []))),
                'comments' => array_values(array_unique(array_map('intval', $data['posting_exceptions']['comments'] ?? []))),
            ];
        }
    }

    private function form(?ForumSection $section = null): View
    {
        $selectedIds = old('edit_posting_exceptions')
            ? old('posting_exceptions', [])
            : ($section?->posting_exceptions ?? []);
        $selectedIds = collect(['topics', 'comments'])->mapWithKeys(fn (string $permission) => [
            $permission => collect(data_get($selectedIds, $permission, []))
                ->filter(fn ($id) => is_scalar($id) && ctype_digit((string) $id))
                ->map(fn ($id) => (int) $id),
        ]);
        $players = User::query()->whereIn('id', $selectedIds->flatten()->unique()->all())->get(['id', 'name']);

        return view('forum::admin.sections.form', [
            'section' => $section,
            'parentSections' => $this->parentSectionOptions($section),
            'postingPlayers' => $selectedIds->map(fn ($ids) => $players->whereIn('id', $ids)),
        ]);
    }

    private function uniqueSlug(string $name, ForumSection $section): string
    {
        $base = Str::slug($name) ?: 'section';
        $slug = $base;
        $suffix = 2;

        while (ForumSection::query()
            ->where('slug', $slug)
            ->when($section->exists, fn ($query) => $query->whereKeyNot($section->id))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /** @return Collection<int, ForumSection> */
    private function parentSectionOptions(?ForumSection $excluded = null): Collection
    {
        return ForumSection::query()
            ->whereNull('parent_id')
            ->when($excluded !== null, fn ($query) => $query->whereKeyNot($excluded->id))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }
}
