<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Auth;

use App\Modules\Auth\Presentation\Http\Middleware\EnsureEmailIsVerified;
use App\Modules\Auth\Presentation\Http\Middleware\EnsureSingleLoginSession;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class ExpiredGameSessionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([EnsureSingleLoginSession::class, EnsureEmailIsVerified::class]);
        Route::middleware(['web', 'auth'])->get('/_test/session/protected', fn () => response('Protected'));
        Route::middleware('web')->get('/_test/session/error', fn () => abort(500));
        Route::middleware('web')->get('/_test/session/csrf', fn () => abort(419));
    }

    public function test_unauthenticated_frame_redirects_entire_window_without_visiting_post_only_login(): void
    {
        $this->get('/_test/session/protected')->assertUnauthorized()
            ->assertHeader('X-Game-Session-Expired', '1')
            ->assertSee('window.top.location.replace', false)
            ->assertDontSee('/login', false);
    }

    public function test_ajax_receives_unauthorized_status_and_home_destination(): void
    {
        $this->getJson('/_test/session/protected')->assertUnauthorized()
            ->assertJsonPath('redirect', route('index'));
    }

    public function test_player_pages_require_an_authenticated_session(): void
    {
        foreach (['character', 'character.professions', 'character.influence', 'character.point'] as $name) {
            $this->get(route($name))->assertUnauthorized()->assertHeader('X-Game-Session-Expired', '1');
        }

        $this->get(route('character.influence.show', 1))->assertUnauthorized();
        $this->post(route('heal', 1))->assertUnauthorized();
        $this->postJson(route('character.point_save'))->assertUnauthorized()->assertJsonPath('redirect', route('index'));
    }

    public function test_state_changes_require_post_and_csrf(): void
    {
        $this->app['env'] = 'local';
        $paths = [
            '/location/move/east', '/location/gate/1', '/fight/attack/monster/1',
            '/fight/attack/1/1/0', '/clan-boss/battle/1/attack/1/0',
            '/heal/1', '/blacksmith/kraft/1', '/items/pickup/1', '/items/put-on/1',
        ];
        foreach ($paths as $path) {
            $this->get($path)->assertStatus(405);
            $this->postJson($path)->assertStatus(419);
        }
        foreach (['/login', '/register', '/gathering/node/1/start', '/gathering/complete', '/gathering/cancel', '/clan-boss/1/attack'] as $path) {
            $this->postJson($path)->assertStatus(419);
        }
    }

    public function test_session_status_is_available_to_guests_and_not_cached(): void
    {
        $response = $this->getJson(route('auth.session.status'));
        $response->assertOk()->assertJsonPath('authenticated', false);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_expired_login_form_can_refresh_its_token_and_falls_back_without_a_modal(): void
    {
        $this->app['env'] = 'local';
        $this->withSession(['_token' => 'current-session-token']);
        $response = $this->getJson(route('auth.login.csrf-token'))->assertOk()
            ->assertJsonPath('token', 'current-session-token');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $this->post(route('login'), [
            '_token' => 'expired-token', 'email' => 'player@example.test', 'password' => 'entered-password',
        ])->assertRedirect(route('index'))
            ->assertSessionMissing('login_error')
            ->assertSessionHas('_old_input', ['email' => 'player@example.test']);
        $this->assertGuest();

        $this->postJson(route('login'), ['_token' => $response->json('token')])
            ->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_session_status_recognizes_authenticated_player(): void
    {
        $user = (new User)->forceFill(['id' => 1])->setRelation('player', null);
        $this->actingAs($user)->getJson(route('auth.session.status'))->assertOk()->assertJsonPath('authenticated', true);
    }

    public function test_method_error_contains_session_check_even_without_web_middleware_running(): void
    {
        $this->post('/_test/session/protected')->assertStatus(405)
            ->assertSee('game-session.js', false)->assertSee('data-check-session="1"', false);
    }

    public function test_server_and_csrf_errors_check_session_instead_of_blindly_redirecting(): void
    {
        foreach (['error' => 500, 'csrf' => 419] as $path => $status) {
            $this->get('/_test/session/'.$path)->assertStatus($status)->assertSee('data-check-session="1"', false);
        }
    }

    public function test_real_server_error_keeps_its_status_for_authenticated_player(): void
    {
        $user = (new User)->forceFill(['id' => 1])->setRelation('player', null);
        $this->actingAs($user)->getJson('/_test/session/error')->assertStatus(500)
            ->assertHeaderMissing('X-Game-Session-Expired');
    }
}
