<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Interface;

use App\Modules\Interface\Application\Mappers\WhoPageViewMapper;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\Carbon;
use Tests\TestCase;

final class WhoPageViewMapperTest extends TestCase
{
    public function test_online_and_location_lists_include_the_full_instant_for_viewer_timezone_conversion(): void
    {
        $user = new User(['name' => 'Test', 'last_online_at' => '2026-12-03 23:50:00']);
        $user->id = 123;
        $player = new Player;
        $player->lvl = 50;
        $player->setRelation('latestActiveInjury', null);
        $user->setRelation('player', $player);
        $user->setRelation('clanMembership', null);
        $user->setRelation('activeChatMute', null);
        $user->setRelation('activeDetention', null);

        $page = (new WhoPageViewMapper)->map(collect([$user]), collect([$user]), Carbon::parse('2026-12-03 23:40:00', 'UTC'));

        foreach ([$page->onlineInGame[0], $page->onlineOnLocation[0]] as $entry) {
            self::assertSame('2026-12-03T23:50:00+00:00', $entry->lastOnlineAt);
            self::assertSame('23:50', $entry->time);
        }
        self::assertSame('2026-12-03T23:50:00+00:00', $user->last_online_at->toIso8601String());
    }
}
