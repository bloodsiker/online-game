<?php

declare(strict_types=1);

namespace App\Modules\Interface\Presentation\Services;

use App\Modules\Forum\Presentation\Services\ForumSitemap;
use App\Modules\Library\Presentation\Services\LibrarySitemap;
use App\Support\CanonicalUrl;

final readonly class SiteSitemap
{
    public function __construct(private LibrarySitemap $library, private ForumSitemap $forum, private GameContentSitemap $content) {}

    /** @return list<array{url: string, lastmod: ?string}> */
    public function entries(): array
    {
        $entries = [['url' => route('index'), 'lastmod' => null], ...$this->library->entries(), ...$this->forum->entries(), ...$this->content->entries()];

        // Карта сайта перечисляет только адреса основного домена: игра открывается и по второму, но индексировать нужен один.
        return array_map(fn (array $entry): array => ['url' => (string) CanonicalUrl::rebase($entry['url'])] + $entry, $entries);
    }
}
