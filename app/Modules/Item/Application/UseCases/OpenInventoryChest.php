<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\UseCases;

use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use App\Modules\Item\Application\Services\ItemService;
use App\Modules\Item\Domain\Exceptions\ChestUnavailableException;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

/** Открывает сундук из рюкзака сразу в рюкзак и отдаёт содержимое для модального окна. */
final readonly class OpenInventoryChest
{
    public function __construct(
        private ItemService $itemService,
        private ChatService $chatService,
        private ItemTooltipCollector $tooltips,
    ) {}

    /**
     * @return array{message: string, itemsLabel: string, items: list<array{id: int, name: string, image: ?string, count: int}>, itemTooltips: array}|null
     *
     * @throws ChestUnavailableException
     */
    public function execute(User $user, int $itemId): ?array
    {
        $loot = $this->itemService->openInventoryChest($user, $itemId);
        if ($loot === null) {
            return null;
        }

        $items = array_map(static fn (array $entry): array => [
            'id' => (int) $entry['share_item_id'],
            'name' => (string) $entry['name'],
            'image' => $entry['image'] ? asset($entry['image']) : null,
            'count' => (int) $entry['count'],
        ], $loot);

        if ($items !== []) {
            $contents = implode(', ', array_map(static fn (array $item): string => '[[share_item_'.$item['id'].']] ×'.$item['count'], $items));
            DB::afterCommit(fn () => $this->chatService->sendLootToUser($user, new LocalizedChatMessage('chat.chest_opened', ['contents' => $contents])));
        }

        $shareItems = ShareItem::query()->whereKey(array_column($items, 'id'))->get();

        return [
            'message' => $items === [] ? __('Сундук открыт, но он оказался пуст.') : __('Сундук открыт.'),
            'itemsLabel' => __('В сундуке:'),
            'items' => $items,
            'itemTooltips' => $items === [] ? [] : $this->tooltips->collectFrom(new ShareItemTooltipStrategy($shareItems))->all(),
        ];
    }
}
