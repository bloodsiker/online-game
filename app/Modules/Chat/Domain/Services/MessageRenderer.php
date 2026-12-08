<?php

declare(strict_types=1);

namespace App\Modules\Chat\Domain\Services;

use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class MessageRenderer
{
    /** Единый список смайлов: используется и рендерером, и панелью выбора */
    public const SMILES = [
        ':bee:' => 'bee.gif',
        ':detstvo:' => 'beeee.gif',
        ':cool:' => 'cool.gif',
        ':dance:' => 'dance.gif',
        ':eda:' => 'eda.gif',
        ':fight:' => 'fight.gif',
        ':fuu:' => 'fuu.gif',
        ':grrr:' => 'grrrr.gif',
        ':hi:' => 'hi.gif',
        ':jump:' => 'jump.gif',
        ':lol:' => 'lol.gif',
        ':love:' => 'love.gif',
        ':love1:' => 'love1.gif',
        ':love2:' => 'love2.gif',
        ':mol:' => 'mol.gif',
        ':money:' => 'money.gif',
        ':no:' => 'no.gif',
        ':nono:' => 'nono.gif',
        ':podozr:' => 'podozren.gif',
        ':rose:' => 'rose.gif',
        ':rr:' => 'rr.gif',
        ':smile:' => 'smile.gif',
        ':son:' => 'son.gif',
        ':speak:' => 'speak.gif',
        ':ogo:' => 'ogo.gif',
        ':bitva:' => 'bitva.gif',
        ':cry:' => 'cry.gif',
        ':dragon:' => 'dragon.gif',
        ':buee:' => 'buee.gif',
        ':drink:' => 'drink.gif',
        ':horse:' => 'horse.gif',
        ':marten:' => 'kunitsa-glance.gif',
        ':karate:' => 'karate.gif',
        ':king:' => 'king.gif',
        ':kiss:' => 'kiss.gif',
        ':knight1:' => 'knight1.gif',
        ':kaldun:' => 'koldun.gif',
        ':ninza:' => 'ninza.gif',
        ':peace:' => 'peace.gif',
        ':stesn:' => 'stesn.gif',
        ':wizard:' => 'wizard.gif',
        ':pobit:' => 'beatenup3.gif',
        ':red:' => 'embarrassed2.gif',
        ':devil:' => 'sarcastic.gif',
        ':ponder:' => 'ponder2.gif',
        ':wink:' => 'winking2.gif',
        ':shok:' => 'shok.gif',
        ':dragon1:' => 'drag_vesna.gif',
        ':sama:' => '_sama.gif',
        ':krapiva:' => 'krapiva_l2.gif',
        ':kaena:' => 'kaena.gif',
        ':duck:' => 'duck.gif',
        ':burglar:' => 'burglar2.gif',
        ':krokokot:' => 'krokokot.gif',
        ':buba:' => 'buba.gif',
        ':bell:' => 'smile_bell.gif',
        ':angel:' => 'angel.gif',
        ':bayan:' => 'bayan.gif',
        ':drop:' => 'drop.gif',
        ':gift:' => 'gift.gif',
        ':sneak:' => 'sneak.gif',
        ':wall:' => 'wall.gif',
        ':zol:' => 'zol.gif',
        ':bolen:' => 'dwbolen.gif',
        ':flag:' => 'dwflag.gif',
        ':hugs:' => 'dwhugs2.gif',
        ':upal:' => 'dwupal.gif',
        ':artovik:' => 'artovik1.gif',
        ':nomoney:' => 'nomoney.gif',
        ':goodbye:' => 'goodbye.gif',
        ':shahter:' => 'shahter.gif',
        ':uchitel:' => 'uchitel.gif',
        ':zanoza:' => 'zanoza.gif',
        ':reverans:' => '20723_090908_shoescrapefloor_female2.gif',
        ':salut:' => 'fwrbg.gif',
        ':dealer:' => 'dealer.gif',
        ':market:' => 'market.gif',
        ':valentinka:' => 'smile_valentinka.gif',
        ':govoril:' => '222govoril.gif',
        ':neotrazima:' => '222neotrazima.gif',
    ];

    /**
     * Escape user input and render shortcodes as safe HTML.
     *
     * [[item_ID]]       → styled item instance name span
     * [[share_item_ID]] → styled shared item name span
     * [[user_ID]]       → player profile link
     * [[money_N]]       → coin icon + amount
     * [[diamond_N]]     → diamond icon + amount
     * to[NAME]          → styled mention prefix
     * :smile:           → smile image
     */
    public function render(string $message, bool $trusted = false): string
    {
        // Trusted messages (system/information/quest) contain safe server-generated HTML
        $escaped = $trusted ? $message : e($message);

        if (! $trusted) {
            $escaped = preg_replace_callback(
                '~(?<![\pL\pN_@="\'/])(?<url>https?://[^\s<>"\']+)~iu',
                static function (array $matches): string {
                    $url = $matches['url'];
                    $trimmedUrl = rtrim($url, '.,!?;:)]}');
                    $trailingText = substr($url, strlen($trimmedUrl));

                    if ($trimmedUrl === '') {
                        return $url;
                    }

                    $mapName = MapLinkTitle::resolve($trimmedUrl);

                    return '<a class="chat-url-title" href="'.$trimmedUrl.'" target="_blank" rel="noopener noreferrer"'.($mapName !== null ? '' : ' data-chat-page-title').'>'
                        .($mapName !== null ? e($mapName) : $trimmedUrl).'</a>'.$trailingText;
                },
                $escaped,
            );
        }

        // Replace [[item_ID]] shortcodes
        $rendered = preg_replace_callback('/\[\[item_(\d+)\]\]/', function ($matches) {
            /** @var Item|null $item */
            $item = Cache::remember(
                'chat:shortcode:item:'.$matches[1],
                now()->addMinutes(5),
                fn (): ?Item => Item::with('itemInfo')->find((int) $matches[1]),
            );

            if (! $item || ! $item->itemInfo) {
                return '<span class="chat-item-unknown" title="Предмет не найден">[???]</span>';
            }

            $name = e($item->getName());
            $name .= $item->upgrade_lvl > 0 ? ' +'.$item->upgrade_lvl : '';
            $color = e($item->itemInfo->rarity?->color() ?? '#666666');
            $desc = e($item->itemInfo->description ?? '');

            $infoUrl = route('items.info', ['id' => $item->id]);

            return '<span class="chat-item" style="color:'.$color.'" title="'.$desc.'"'
                .' onclick="window.open(\''.$infoUrl.'\', \'\', \'width=730,height=550,location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no\'); return false;">'
                .$name.'</span>';
        }, $escaped);

        // Replace [[share_item_ID]] shortcodes
        $rendered = preg_replace_callback('/\[\[share_item_(\d+)\]\]/', function ($matches) {
            /** @var ShareItem|null $item */
            $item = Cache::remember(
                'chat:shortcode:share_item:'.$matches[1],
                now()->addMinutes(5),
                fn (): ?ShareItem => ShareItem::find((int) $matches[1]),
            );

            if (! $item) {
                return '<span class="chat-item-unknown" title="Предмет не найден">[???]</span>';
            }

            $name = e($item->name);
            $color = e($item->rarity?->color() ?? '#666666');
            $desc = e($item->description ?? '');
            $infoUrl = route('items.info.share', ['id' => $item->id]);

            return '<span class="chat-item" style="color:'.$color.'" title="'.$desc.'"'
                .' onclick="window.open(\''.$infoUrl.'\', \'\', \'width=730,height=550,location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no\'); return false;">'
                .$name.'</span>';
        }, $rendered);

        // Replace [[user_ID]] shortcodes with profile links
        $rendered = preg_replace_callback('/\[\[user_(\d+)\]\]/', function ($matches) {
            /** @var User|null $user */
            $user = Cache::remember(
                'chat:shortcode:user:'.$matches[1],
                now()->addMinutes(5),
                fn (): ?User => User::find((int) $matches[1]),
            );

            if (! $user) {
                return '<span class="chat-item-unknown" title="Персонаж не найден">[???]</span>';
            }

            $url = route('info.user', ['id' => $user->id]);

            return '<a href="'.$url.'" class="chat-user" title="Информация о персонаже"'
                .' onclick="window.open(\''.$url.'\', \'\', \'width=930,height=800,location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no\'); return false;">'
                .'<b>'.e($user->name).'</b></a>';
        }, $rendered);

        // Replace [[money_N]] / [[diamond_N]] currency shortcodes
        $currencies = [
            'money' => ['icon' => 'img/icon/m_game.gif', 'title' => 'Монеты'],
            'diamond' => ['icon' => 'img/icon/m_dmd.gif', 'title' => 'Диаманты'],
        ];
        foreach ($currencies as $code => $currency) {
            $rendered = preg_replace(
                '/\[\['.$code.'_(\d+)\]\]/',
                '<span title="'.$currency['title'].'"><img src="'.asset($currency['icon'])
                    .'" width="11" height="11" align="absmiddle" alt="'.$currency['title'].'"></span>&nbsp;$1',
                $rendered,
            );
        }

        // Cache the mention target's compact public identity for the shared chat player UI.
        $rendered = preg_replace_callback(
            '/^to\[([^\]]+)\]\s*-?\s*/iu',
            static function (array $matches): string {
                $nickname = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $name = e($nickname);
                $recipient = Cache::remember(
                    'chat:mention:user:'.hash('sha256', $nickname),
                    now()->addMinute(),
                    static function () use ($nickname): ?array {
                        $user = User::query()
                            ->with(['player', 'clanMembership.clan'])
                            ->where('name', $nickname)
                            ->first();

                        if ($user === null) {
                            return null;
                        }

                        $clan = $user->clanMembership?->clan;

                        return [
                            'id' => (int) $user->id,
                            'level' => $user->player?->lvl === null ? null : (int) $user->player->lvl,
                            'clan_id' => $clan?->id === null ? null : (int) $clan->id,
                            'clan_icon' => $clan?->icon ? Storage::disk('public')->url($clan->icon) : null,
                        ];
                    },
                );
                $userId = $recipient['id'] ?? null;
                $class = 'chat-to-recipient n'.($userId ? ' player-link' : '');
                $idAttribute = $userId ? ' data-uid="'.(int) $userId.'"' : '';
                $clanIcon = '';
                if (! empty($recipient['clan_id']) && ! empty($recipient['clan_icon'])) {
                    $clanUrl = route('clan.public', ['clan' => (int) $recipient['clan_id']]);
                    $clanIcon = '<a href="'.$clanUrl.'" title="Информация о клане"'
                        .' onclick="chatOpenClanInfo(this.href); return false;">'
                        .'<img src="'.e($recipient['clan_icon']).'" class="chat-clan-icon" width="13" height="13" alt=""></a> ';
                }
                $level = ! empty($recipient['level']) ? ' <small class="chat-level">['.(int) $recipient['level'].']</small>' : '';
                $info = $userId
                    ? ' <a href="#" title="Информация о персонаже" onclick="chatOpenUserInfo('.(int) $userId.'); return false;">'
                        .'<img src="'.asset('main/images/player_info.gif').'" width="10" height="10" align="absmiddle" alt=""></a>'
                    : '';

                return '<span class="chat-to">» '.$clanIcon.'<a href="#" class="'.$class.'"'.$idAttribute.' data-name="'.$name.'"'
                    .' onclick="chatPlayerClick(Number(this.dataset.uid || 0), this.dataset.name); return false;">'.$name.'</a>'
                    .$level.$info.'</span> ';
            },
            $rendered,
        );

        // Replace smile shortcodes with images
        static $smileMap = null;
        if ($smileMap === null) {
            $smileMap = [];
            foreach (self::SMILES as $code => $file) {
                $smileMap[$code] = '<img src="'.asset('data/smiles/'.$file)
                    .'" class="chat-smile" style="vertical-align: middle;" alt="'.$code.'" title="'.$code.'">';
            }
        }

        return strtr($rendered, $smileMap);
    }
}
