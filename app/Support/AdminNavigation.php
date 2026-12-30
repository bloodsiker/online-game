<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Собирает меню админки из config/admin_navigation.php:
 * резолвит URL, отмечает активные пункты, отбрасывает несуществующие роуты.
 */
final class AdminNavigation
{
    /** @var list<array{label: string, items: list<array<string, mixed>>}>|null */
    private ?array $groups = null;

    public function __construct(private readonly Request $request) {}

    /**
     * @return list<array{label: string, active: bool, items: list<array<string, mixed>>}>
     */
    public function groups(): array
    {
        if ($this->groups !== null) {
            return $this->groups;
        }

        $groups = [];

        foreach ((array) config('admin_navigation', []) as $group) {
            $items = [];

            foreach ($group['items'] ?? [] as $item) {
                $resolved = $this->resolveItem(item: $item);

                if ($resolved !== null) {
                    $items[] = $resolved;
                }
            }

            if ($items === []) {
                continue;
            }

            $groups[] = [
                'label' => (string) $group['label'],
                'active' => in_array(true, array_column($items, 'active'), true),
                'items' => $items,
            ];
        }

        return $this->groups = $groups;
    }

    /**
     * Плоский список для быстрого поиска (Ctrl+K): страницы + действия «создать».
     *
     * @return list<array{label: string, hint: string, url: string, icon: string, keywords: string}>
     */
    public function searchEntries(): array
    {
        $entries = [];

        foreach ($this->groups() as $group) {
            foreach ($group['items'] as $item) {
                $leaves = $item['children'] !== []
                    ? array_map(
                        static fn (array $child): array => $child + ['icon' => $item['icon'], 'parent' => $item['label']],
                        $item['children'],
                    )
                    : [$item + ['parent' => null]];

                foreach ($leaves as $leaf) {
                    $hint = $leaf['parent'] !== null ? $group['label'].' · '.$leaf['parent'] : $group['label'];

                    $entries[] = [
                        'label' => $leaf['label'],
                        'hint' => $hint,
                        'url' => $leaf['url'],
                        'icon' => $leaf['icon'],
                        'keywords' => trim(($leaf['parent'] ?? '').' '.$leaf['keywords']),
                    ];

                    if ($leaf['createUrl'] !== null) {
                        $entries[] = [
                            'label' => 'Создать: '.$leaf['label'],
                            'hint' => $hint,
                            'url' => $leaf['createUrl'],
                            'icon' => 'bx-plus',
                            'keywords' => 'новый добавить create '.$leaf['keywords'],
                        ];
                    }
                }
            }
        }

        return $entries;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    private function resolveItem(array $item): ?array
    {
        $children = [];

        foreach ($item['children'] ?? [] as $child) {
            $resolvedChild = $this->resolveItem(item: $child);

            if ($resolvedChild !== null) {
                $children[] = $resolvedChild;
            }
        }

        $route = $item['route'] ?? null;
        $hasRoute = is_string($route) && Route::has($route);

        if (! $hasRoute && $children === []) {
            return null;
        }

        $patterns = $item['active'] ?? ($hasRoute ? [$route] : []);
        $create = $item['create'] ?? null;

        return [
            'label' => (string) $item['label'],
            'icon' => (string) ($item['icon'] ?? 'bx-chevron-right'),
            'url' => $hasRoute ? route($route) : null,
            'createUrl' => is_string($create) && Route::has($create) ? route($create) : null,
            'keywords' => (string) ($item['keywords'] ?? ''),
            'active' => ($patterns !== [] && $this->request->routeIs(...$patterns))
                || in_array(true, array_column($children, 'active'), true),
            'children' => $children,
        ];
    }
}
