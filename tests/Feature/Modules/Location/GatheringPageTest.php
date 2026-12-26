<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Location;

use App\Modules\Location\Application\UseCases\GetGatheringPage;
use App\Modules\Location\Application\Services\GatheringService;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\Map;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Mockery;
use Tests\TestCase;

class GatheringPageTest extends TestCase
{
    public function test_it_builds_shared_map_gathering_page(): void
    {
        $page = $this->makeUseCase()->execute($this->makeUser());

        $this->assertSame(118, $page->locationId);
        $this->assertSame(7, $page->mapId);
        $this->assertSame('Заросшая дорога', $page->mapName);
        $this->assertSame('Травник', $page->professions[0]['name']);
        $this->assertSame('Лечебная трава', $page->nodes[0]['name']);
        $this->assertSame('/location', parse_url($page->backUrl, PHP_URL_PATH));
    }

    public function test_gathering_view_uses_server_endpoints_and_double_click_nodes(): void
    {
        $this->withoutVite();
        $page = $this->makeUseCase()->execute($this->makeUser());
        $html = view('location::gathering', ['page' => $page])->render();

        $this->assertStringContainsString('id="gathering-app"', $html);
        $this->assertStringContainsString('overflow: scroll', $html);
        $this->assertStringContainsString('.gathering-modal { position: absolute; top: 50%; left: 50%', $html);
        $this->assertStringContainsString('gathering-busy-pulse', $html);
        $this->assertStringNotContainsString('function renderSelection()', $html);
        preg_match('/<script type="application\/json" id="gathering-data">(.*?)<\/script>/s', $html, $matches);
        $data = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(7, $data['mapId']);
        $this->assertSame(50, $data['nodes'][0]['id']);
        $this->assertSame('Лечебная трава', $data['nodes'][0]['name']);
        $this->assertSame('Травник', $data['professions'][0]['name']);
        $this->assertSame('/gathering/state', parse_url($data['stateUrl'], PHP_URL_PATH));
        $this->assertStringContainsString('__NODE__', $data['startUrl']);
        $this->assertSame('/gathering/complete', parse_url($data['completeUrl'], PHP_URL_PATH));
        $this->assertSame('/gathering/cancel', parse_url($data['cancelUrl'], PHP_URL_PATH));
        $this->assertNotEmpty($data['serverTime']);
    }

    public function test_gathering_routes_are_registered(): void
    {
        $this->assertSame('/gathering', parse_url(route('gathering'), PHP_URL_PATH));
        $this->assertSame('/gathering/state', parse_url(route('gathering.state'), PHP_URL_PATH));
        $this->assertSame('/gathering/complete', parse_url(route('gathering.complete'), PHP_URL_PATH));
    }

    public function test_gathering_write_routes_are_protected_by_csrf_token(): void
    {
        // С рефакторинга 3ddc8db9 сбор шлёт CSRF-токен, исключения из проверки убраны.
        foreach (['gathering.start', 'gathering.complete', 'gathering.cancel'] as $routeName) {
            $route = app('router')->getRoutes()->getByName($routeName);

            $this->assertNotNull($route);
            $this->assertNotContains(PreventRequestForgery::class, $route->excludedMiddleware());
        }
    }

    private function makeUseCase(): GetGatheringPage
    {
        $service = Mockery::mock(GatheringService::class);
        $service->shouldReceive('state')->once()->andReturn([
            'enabled' => true,
            'message' => null,
            'professions' => [[
                'id' => 10,
                'name' => 'Травник',
                'level' => 1,
                'experience' => 0,
                'levelExperience' => 0,
                'levelExperienceRequired' => 100,
            ]],
            'nodes' => [[
                'id' => 50,
                'name' => 'Лечебная трава',
                'image' => '/img/herb.png',
                'x' => 25,
                'y' => 40,
                'gatherTime' => 5,
            ]],
            'activeAttempt' => null,
        ]);

        return new GetGatheringPage($service);
    }

    private function makeUser(): User
    {
        $map = (new Map)->forceFill(['id' => 7, 'name' => 'Заросшая дорога']);
        $map->exists = true;

        $location = (new Location)->forceFill([
            'id' => 118,
            'map_id' => 7,
            'name' => 'Тихая поляна',
            'description' => 'Здесь растут лечебные травы.',
            'image' => null,
        ]);
        $location->exists = true;
        $location->setRelation('map', $map);

        $player = (new Player)->forceFill(['id' => 1, 'hp_now' => 100]);
        $player->exists = true;

        $user = (new User)->forceFill(['id' => 1, 'player_id' => 1, 'location_id' => 118]);
        $user->exists = true;
        $user->setRelation('currentLocation', $location);
        $user->setRelation('player', $player);

        return $user;
    }
}
