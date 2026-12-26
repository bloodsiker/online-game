<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Octane;

use App\Support\Octane\FlushRouteController;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Route;
use Laravel\Octane\Events\RequestHandled;
use Tests\TestCase;

final class FlushRouteControllerTest extends TestCase
{
    public function test_handled_request_drops_the_cached_controller_of_its_route(): void
    {
        $route = (new Route(['GET'], '/probe', ['uses' => OctaneProbeController::class.'@show']))
            ->setContainer($this->app);
        $first = $route->getController();
        $this->assertSame($first, $route->getController(), 'Laravel кэширует контроллер на маршруте.');

        $request = Request::create('/probe');
        $request->setRouteResolver(fn (): Route => $route);
        (new FlushRouteController)->handle(new RequestHandled($this->app, $request, new Response));

        $this->assertNotSame($first, $route->getController());
    }

    public function test_request_without_route_is_ignored(): void
    {
        (new FlushRouteController)->handle(new RequestHandled($this->app, Request::create('/'), new Response));

        $this->addToAssertionCount(1);
    }
}

final class OctaneProbeController
{
    public function show(): string
    {
        return 'ok';
    }
}
