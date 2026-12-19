<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Services;

use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use Illuminate\Support\Collection;

/**
 * ББ-коды анкеты («О себе», «Заметки»). Текст сначала экранируется целиком, затем
 * разрешённые теги превращаются в разметку — свой HTML вставить нельзя.
 * Теги разбираются в пределах одной строки, поэтому незакрытый тег не ломает вёрстку,
 * а просто остаётся текстом.
 *
 * [b] [i] [u] [s] [color=red] — оформление; строка с «[*]» — пункт списка;
 * [[item_ID]] — ссылка на предмет, как в чате. Внешних ссылок нет намеренно.
 */
final class ProfileMarkupRenderer
{
    /** Палитра цветов: ключ в теге => CSS-цвет. Произвольный цвет не принимается. */
    public const COLORS = [
        'red' => '#b00000',
        'orange' => '#c05a00',
        'gold' => '#a07800',
        'green' => '#2e7d32',
        'blue' => '#1565c0',
        'purple' => '#7b1fa2',
        'brown' => '#6c382c',
        'gray' => '#6b6b6b',
    ];

    /** Не больше стольких ссылок на предметы на один текст — остальные остаются текстом. */
    private const MAX_ITEMS = 30;

    private const SIMPLE_TAGS = ['b' => 'b', 'i' => 'i', 'u' => 'u', 's' => 's'];

    public function render(?string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", (string) $text);
        if (trim($text) === '') {
            return '';
        }

        $items = $this->loadItems($text);
        $html = '';
        $list = [];
        foreach (explode("\n", $text) as $line) {
            if (preg_match('/^\s*\[\*\]\s?(.*)$/u', $line, $match) === 1) {
                $list[] = '<li>'.$this->renderLine($match[1], $items).'</li>';

                continue;
            }
            $html .= $this->flushList($list);
            $html .= $this->renderLine($line, $items).'<br>';
        }
        $html .= $this->flushList($list);

        return (string) preg_replace('~(<br>)+$~', '', $html);
    }

    /** @param  list<string>  $list */
    private function flushList(array &$list): string
    {
        if ($list === []) {
            return '';
        }
        $html = '<ul class="profile-markup-list">'.implode('', $list).'</ul>';
        $list = [];

        return $html;
    }

    /** @param  Collection<int, Item>  $items */
    private function renderLine(string $line, Collection $items): string
    {
        $html = e($line);

        // Вложенные теги ([b][i]…[/i][/b]) — несколько проходов, пока что-то меняется.
        for ($pass = 0; $pass < 8; $pass++) {
            $before = $html;
            foreach (self::SIMPLE_TAGS as $tag => $element) {
                $html = (string) preg_replace('~\['.$tag.'\](.+?)\[/'.$tag.'\]~iu', '<'.$element.'>$1</'.$element.'>', $html);
            }
            $html = (string) preg_replace_callback(
                '~\[color=([a-z]+)\](.+?)\[/color\]~iu',
                static fn (array $m): string => isset(self::COLORS[strtolower($m[1])])
                    ? '<span style="color:'.self::COLORS[strtolower($m[1])].'">'.$m[2].'</span>'
                    : $m[0],
                $html,
            );
            if ($html === $before) {
                break;
            }
        }

        return (string) preg_replace_callback('~\[\[item_(\d+)\]\]~', function (array $m) use ($items): string {
            $item = $items->get((int) $m[1]);
            if ($item === null || $item->itemInfo === null) {
                return $m[0];
            }
            $name = $item->getName().($item->upgrade_lvl > 0 ? ' +'.$item->upgrade_lvl : '');
            $color = $item->itemInfo->rarity?->color() ?? '#666666';

            return '<a class="profile-markup-item" href="'.e(route('items.info', ['id' => $item->id])).'" target="_blank" rel="noopener"'
                .' style="color:'.e($color).'">['.e($name).']</a>';
        }, $html);
    }

    /** @return Collection<int, Item> */
    private function loadItems(string $text): Collection
    {
        preg_match_all('~\[\[item_(\d+)\]\]~', $text, $matches);
        $ids = array_slice(array_values(array_unique(array_map('intval', $matches[1]))), 0, self::MAX_ITEMS);

        return $ids === []
            ? new Collection
            : Item::with('itemInfo')->whereIn('id', $ids)->get()->keyBy('id');
    }
}
