<?php

declare(strict_types=1);

namespace App\Modules\Library\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Library\Application\Services\BestiaryCatalogService;
use App\Modules\Library\Application\Services\LibraryEntityRegistry;
use App\Modules\Library\Application\UseCases\GetPublicLibraryArticle;
use App\Modules\Library\Domain\Enums\LibraryCategoryContentType;
use App\Modules\Library\Infrastructure\Persistence\Models\LibraryArticle;
use App\Modules\Library\Infrastructure\Persistence\Models\LibraryCategory;
use App\Modules\Library\Presentation\Services\LibrarySeo;
use App\Modules\Library\Presentation\Services\LibraryShortcodeRenderer;
use App\Modules\Library\Presentation\Services\LibraryUrls;
use App\Modules\Location\Application\UseCases\GetMapsPage;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Monster\Domain\Enums\MonsterType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LibraryController extends Controller
{
    public function __construct(private readonly LibrarySeo $seo, private readonly LibraryUrls $urls) {}

    public function index(
        string $locale,
        Request $request,
        BestiaryCatalogService $bestiary,
        GetMapsPage $mapsPage,
    ): View|RedirectResponse {
        $selectedCategory = null;
        if ($request->filled('category')) {
            $selectedCategory = LibraryCategory::query()->where('is_active', true)->where('slug', $request->input('category'))->firstOrFail();
        }

        $categories = $this->navigationCategories();

        if ($selectedCategory?->content_type === LibraryCategoryContentType::MONSTERS) {
            $filters = $request->validate([
                'q' => ['nullable', 'string', 'max:100'],
                'level_from' => ['nullable', 'integer', 'min:1', 'max:10000'],
                'level_to' => ['nullable', 'integer', 'min:1', 'max:10000', 'gte:level_from'],
                'map_id' => ['nullable', 'integer', 'exists:maps,id'],
                'location_id' => ['nullable', 'integer', 'exists:locations,id'],
                'boss' => ['nullable', Rule::in(['all', '0', '1'])],
                'monster_type' => ['nullable', Rule::enum(MonsterType::class)],
            ]);

            return view('library::bestiary', [
                'seo' => $this->seo->index(request: $request, category: $selectedCategory),
                'libraryUrls' => $this->urls,
                'categories' => $categories,
                'selectedCategory' => $selectedCategory,
                'filters' => $filters,
                ...$bestiary->get($filters),
            ]);
        }

        if ($selectedCategory?->content_type === LibraryCategoryContentType::MAPS) {
            $filters = $request->validate([
                'location_id' => ['nullable', 'integer', 'min:1'],
            ]);
            $user = $request->user();
            $currentMapId = $user?->loadMissing('currentLocation')->currentLocation?->map_id;
            $locationSearchId = $request->filled('location_id')
                ? (int) $filters['location_id']
                : null;
            $searchedLocation = $locationSearchId !== null
                ? Location::query()->with('map')->find($locationSearchId)
                : null;

            return view('library::maps', [
                'seo' => $this->seo->index(request: $request, category: $selectedCategory),
                'libraryUrls' => $this->urls,
                'categories' => $categories,
                'selectedCategory' => $selectedCategory,
                'page' => $mapsPage->execute($currentMapId !== null ? (int) $currentMapId : null),
                'locationSearchId' => $locationSearchId,
                'searchedLocation' => $searchedLocation,
                'bestiaryCategory' => LibraryCategory::query()
                    ->where('is_active', true)
                    ->where('content_type', LibraryCategoryContentType::MONSTERS->value)
                    ->first(),
            ]);
        }

        $categoryIds = $selectedCategory
            ? $this->urls->activeCategoryIds($selectedCategory)
            : [];

        $articlesQuery = LibraryArticle::query()
            ->published()
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->with('category')
            ->when($categoryIds !== [], fn ($query) => $query->whereIn('category_id', $categoryIds))
            ->when($request->filled('q'), fn ($query) => $query->searchTranslations('%'.mb_strtolower($request->string('q')->toString()).'%', ['title', 'excerpt', 'content']))
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->orderBy('id');

        if ($selectedCategory && ! $request->filled('q')) {
            // Тот же выбор, что и в LibraryUrls::category() — ссылки ведут сразу на эту статью.
            $firstArticle = $this->urls->firstArticle($selectedCategory);

            if ($firstArticle) {
                return redirect()->to($this->urls->article(
                    slug: $firstArticle->slug,
                    categorySlug: $firstArticle->category->slug,
                ));
            }
        }

        $articles = $articlesQuery
            ->paginate(20)
            ->withQueryString();

        return view('library::index', [
            ...compact('categories', 'articles', 'selectedCategory'),
            'seo' => $this->seo->index(request: $request, category: $selectedCategory),
            'libraryUrls' => $this->urls,
        ]);
    }

    public function redirectArticle(string $locale, string $slug, Request $request, GetPublicLibraryArticle $articles): RedirectResponse
    {
        $article = $articles->execute(slug: $slug);

        return redirect()->to($this->urls->article(
            slug: $article->slug, parameters: $request->query(), locale: $locale, categorySlug: $article->category->slug,
        ), 301);
    }

    public function show(
        string $locale,
        string $category,
        string $slug,
        Request $request,
        LibraryShortcodeRenderer $renderer,
        LibraryEntityRegistry $entities,
        GetPublicLibraryArticle $articles,
    ): View|RedirectResponse {
        $article = $articles->execute(slug: $slug);
        if ($category !== $article->category->slug || $request->query->has('category')) {
            return redirect()->to($this->urls->article(
                slug: $article->slug, parameters: $request->query(), categorySlug: $article->category->slug,
            ), 301);
        }
        $locales = $this->seo->articleLocales($article);
        abort_if($locales === [], 404);
        if (! in_array($locale, $locales, true)) {
            return redirect()->to($this->urls->article(slug: $article->slug, locale: $locales[0], categorySlug: $article->category->slug));
        }

        if ($request->header('X-Chat-Link-Preview') !== '1') {
            LibraryArticle::withoutTimestamps(fn () => $article->increment('views_count'));
        }
        $article->rendered_content = $this->urls->localizeContentLinks($renderer->render($article->content));
        $categories = $this->navigationCategories();
        $navigationCategory = $article->category;

        $articleNavigation = LibraryArticle::query()
            ->published()
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->with('category')
            ->whereIn('category_id', $this->urls->activeCategoryIds($navigationCategory))
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->orderBy('id')
            ->get();

        $linkedEntities = $article->links->map(fn ($link): array => [
            'type' => $entities->typeLabel($link->entity_type),
            'label' => $link->custom_label ?: ($entities->label($link->entity_type, (int) $link->entity_id) ?? '#'.$link->entity_id),
        ]);

        return view('library::show', [
            'seo' => $this->seo->article($article),
            'libraryUrls' => $this->urls,
            'article' => $article,
            'selectedCategory' => $navigationCategory,
            'linkedEntities' => $linkedEntities,
            'itemTooltipScript' => $renderer->tooltipScript(),
            'articleNavigation' => $articleNavigation,
            'categories' => $categories,
        ]);
    }

    /** @return Collection<int, LibraryCategory> */
    private function navigationCategories(): Collection
    {
        $categories = LibraryCategory::query()
            ->where('is_active', true)
            ->withCount(['articles' => fn ($query) => $query->published()])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return $this->categoryTree($categories);
    }

    /**
     * @param  Collection<int, LibraryCategory>  $categories
     * @return Collection<int, LibraryCategory>
     */
    private function categoryTree(Collection $categories): Collection
    {
        $grouped = $categories->groupBy(fn (LibraryCategory $category): int => (int) ($category->parent_id ?? 0));

        $build = function (int $parentId) use (&$build, $grouped): Collection {
            $children = new Collection($grouped->get($parentId, collect())->values()->all());
            foreach ($children as $child) {
                $child->setRelation('children', $build((int) $child->id));
            }

            return $children;
        };

        return $build(0);
    }
}
