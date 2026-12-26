<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Event;

use App\Modules\Chat\Application\Services\ChatMessageTranslator;
use App\Modules\Chat\Application\Services\MessageRenderer;
use App\Modules\Clan\Domain\Models\Clan;
use App\Modules\Clan\Domain\Models\ClanMember;
use App\Modules\Event\Application\Appearances\AppearanceAnnouncement;
use App\Modules\Event\Infrastructure\Persistence\Models\AppearanceRun;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Tests\TestCase;

final class AppearanceAnnouncementTest extends TestCase
{
    public function test_item_links_use_catalog_id_rarity_color_and_viewer_language(): void
    {
        $run = new AppearanceRun;
        $run->type = 'item';
        $run->snapshot = [
            'entry' => ['id' => 80], 'target_rarity' => 'uncommon',
            'target' => ['ru' => 'Необычный свиток заточки оружия', 'uk' => 'Незвичайний сувій заточування зброї'],
            'territory' => ['ru' => 'Нейрин', 'uk' => 'Нейрін'],
        ];
        $message = (new AppearanceAnnouncement)->build($run, [
            'ru' => ':player нашёл :item. Карта: :territory.',
            'uk' => ':territory: :player знайшов :item.',
        ], '<script>alert(1)</script>');
        foreach (['ru' => 'Необычный свиток заточки оружия', 'uk' => 'Незвичайний сувій заточування зброї'] as $locale => $name) {
            $html = app(ChatMessageTranslator::class)->render($message, $locale);
            self::assertStringContainsString('href="'.route('items.info.share', ['id' => 80]).'"', $html);
            self::assertStringContainsString('style="color: #339900;"', $html);
            self::assertStringContainsString('>'.$name.'</a>', $html);
            self::assertStringNotContainsString('<script>', $html);
            self::assertStringContainsString('&lt;script&gt;', $html);
            self::assertStringContainsString('style="color: #339900;"', (new MessageRenderer)->render($html, true));
        }
    }

    public function test_finder_and_boss_participants_have_clickable_nickname_clan_level_and_info(): void
    {
        $user = new User;
        $user->id = 77;
        $user->name = 'Hero <script>';
        $player = new Player;
        $player->lvl = 50;
        $clan = new Clan;
        $clan->id = 5;
        $clan->icon = 'clan_icons/test.gif';
        $membership = new ClanMember;
        $membership->setRelation('clan', $clan);
        $user->setRelation('player', $player);
        $user->setRelation('clanMembership', $membership);
        $builder = new AppearanceAnnouncement;
        $run = new AppearanceRun;
        $run->type = 'monster';
        $run->snapshot = ['target' => ['ru' => 'Страж', 'uk' => 'Вартовий'], 'territory' => ['ru' => 'Нейрин', 'uk' => 'Нейрін']];
        foreach ([':player', ':players'] as $token) {
            $message = $builder->build($run, ['ru' => $token.' победил :monster', 'uk' => $token.' переміг :monster'], $user->name, [$builder->member($user)]);
            foreach (['ru', 'uk'] as $locale) {
                $html = app(ChatMessageTranslator::class)->render($message, $locale);
                self::assertStringContainsString('class="player-link n" data-uid="77"', $html);
                self::assertStringContainsString('chatPlayerClick(', $html);
                self::assertStringContainsString('<small class="chat-level" style="color:#666;">[50]</small>', $html);
                self::assertStringContainsString('chatOpenUserInfo(77)', $html);
                self::assertStringContainsString('player_info.gif', $html);
                self::assertStringContainsString('/clan-info/5', $html);
                self::assertStringContainsString('clan_icons/test.gif', $html);
                self::assertStringNotContainsString('<script>', $html);
                self::assertStringContainsString('&lt;script&gt;', $html);
            }
        }
    }

    public function test_player_without_clan_keeps_nickname_level_and_info(): void
    {
        $user = new User;
        $user->id = 42;
        $user->name = 'Hero';
        $player = new Player;
        $player->lvl = 6;
        $user->setRelation('player', $player);
        $user->setRelation('clanMembership', null);
        $html = app(ChatMessageTranslator::class)->render((new AppearanceAnnouncement)->member($user), 'ru');
        self::assertStringContainsString('data-uid="42"', $html);
        self::assertStringContainsString('[6]', $html);
        self::assertStringContainsString('chatOpenUserInfo(42)', $html);
        self::assertStringNotContainsString('chat-clan-icon', $html);
    }

    public function test_monster_announcements_keep_plain_translated_names(): void
    {
        $run = new AppearanceRun;
        $run->type = 'monster';
        $run->snapshot = ['target' => ['ru' => 'Страж', 'uk' => 'Вартовий'], 'territory' => ['ru' => 'Нейрин', 'uk' => 'Нейрін']];
        $message = (new AppearanceAnnouncement)->build($run, ['ru' => ':monster в :territory.', 'uk' => ':monster у :territory.'], '');
        self::assertSame('Вартовий у Нейрін.', app(ChatMessageTranslator::class)->render($message, 'uk'));
    }
}
