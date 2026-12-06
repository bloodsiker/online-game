<?php

declare(strict_types=1);

namespace App\Modules\Event\Application\Appearances;

use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Event\Infrastructure\Persistence\Models\AppearanceRun;
use App\Modules\Share\Domain\Enums\ItemRarity;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Storage;

final class AppearanceAnnouncement
{
    public function build(AppearanceRun $run, array $variant, string $player, ?array $members = null, ?string $playerSex = null): LocalizedChatMessage
    {
        if ($run->type === 'item' && $run->status === 'found') {
            $variant = AppearancePlayerGrammar::normalizeItemSuccess($variant);
        }
        $snapshot = $run->snapshot;
        $item = null;
        if ($run->type === 'item') {
            $itemName = $snapshot['target'];
            $quantity = (int) ($snapshot['entry']['quantity'] ?? 1);
            if ($quantity > 1) {
                foreach ($itemName as $locale => $translation) {
                    $itemName[$locale] = $translation.' ('.$quantity.' шт.)';
                }
            }
            // Runs created before link support have no rarity in their snapshot.
            $rarity = $snapshot['target_rarity'] ?? ShareItem::whereKey($snapshot['entry']['id'])->value('rarity');
            $rarity = $rarity instanceof ItemRarity ? $rarity : (ItemRarity::tryFrom((string) $rarity) ?? ItemRarity::COMMON);
            $item = new LocalizedChatMessage('chat.appearance_item_link', [
                'url' => route('items.info.share', ['id' => $snapshot['entry']['id']]),
                'name' => ['translations' => $itemName],
                'color' => $rarity->color(),
            ]);
        }
        $parts = [];
        foreach (['ru', 'uk'] as $locale) {
            $name = $snapshot['target'][$locale] ?? $snapshot['target']['ru'] ?? '';
            // Split the template first: names supplied as parameters cannot inject new tokens or markup.
            $parts[$locale] = array_map(fn (string $part) => match ($part) {
                ':item' => $item ?? $name,
                ':player', ':players' => $members ?? $player,
                default => strtr($part, [
                    ':territory' => $snapshot['territory'][$locale] ?? $snapshot['territory']['ru'] ?? '',
                    ':monster' => $name,
                    ...AppearancePlayerGrammar::tokens($playerSex, $locale),
                ]),
            }, preg_split('/(:item|:players|:player)(?![a-z_])/u', $variant[$locale], -1, PREG_SPLIT_DELIM_CAPTURE));
        }

        return new LocalizedChatMessage('chat.appearance_rich_notice', $parts);
    }

    /** Uses the same nickname click handler, level and info window as existing boss notices. */
    public function member(User $user): LocalizedChatMessage
    {
        $user->loadMissing([
            'player' => static fn ($query) => $query->without('race'),
            'clanMembership.clan' => static fn ($query) => $query->without('owner'),
        ]);
        $clan = $user->clanMembership?->clan;

        return new LocalizedChatMessage('chat.boss_defeat_member', [
            'name' => $user->name, 'level' => (int) ($user->player?->lvl ?? 0), 'user_id' => (int) $user->id,
            'icon' => asset('main/images/player_info.gif'),
            'clan_icon' => $clan?->icon ? new LocalizedChatMessage('chat.appearance_clan_icon', [
                'url' => route('clan.public', ['clan' => $clan->id]),
                'icon' => new LocalizedChatMessage('chat.clan_icon', ['url' => Storage::disk('public')->url($clan->icon)]),
            ]) : '',
        ]);
    }
}
