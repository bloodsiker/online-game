<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Chat;

use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\Services\ChatAfkService;
use App\Modules\Chat\Application\UseCases\SendSystemMessage;
use App\Modules\Chat\Domain\Events\ChatAfkChanged;
use App\Modules\Chat\Domain\Models\ChatMessage;
use App\Modules\Chat\Presentation\Http\Middleware\ClearChatAfkOnActivity;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class ChatAfkTest extends TestCase
{
    /** @var list<array{user: int, key: string, params: array<string, mixed>}> */
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        config()->set('cache.default', 'array');
        DB::purge('sqlite');
        Cache::flush();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('location_id')->nullable();
            $table->timestamp('last_online_at')->nullable();
            $table->timestamp('afk_since')->nullable();
            $table->string('afk_message', 200)->nullable();
        });

        Event::fake([ChatAfkChanged::class]);

        $system = Mockery::mock(SendSystemMessage::class);
        $system->shouldReceive('toUser')->andReturnUsing(function (User $user, LocalizedChatMessage $message): ChatMessage {
            $this->sent[] = ['user' => (int) $user->id, 'key' => $message->key, 'params' => $message->params];

            return new ChatMessage;
        });
        $this->app->instance(SendSystemMessage::class, $system);
    }

    public function test_afk_command_is_parsed_with_optional_text(): void
    {
        $this->assertSame('', ChatAfkService::parseCommand('/afk'));
        $this->assertSame('Ушёл ужинать', ChatAfkService::parseCommand('  /AFK   Ушёл ужинать '));
        $this->assertNull(ChatAfkService::parseCommand('/afkk'));
        $this->assertNull(ChatAfkService::parseCommand('prv[Bob] /afk'));
        $this->assertNull(ChatAfkService::normalizeMessage("   \n "));
        $this->assertSame(ChatAfkService::MESSAGE_MAX_LENGTH, mb_strlen((string) ChatAfkService::normalizeMessage(str_repeat('я', 300))));
    }

    public function test_enable_keeps_start_time_when_text_changes_and_disable_keeps_text_for_next_time(): void
    {
        $user = $this->user('Mage');
        $afk = app(ChatAfkService::class);

        $this->travelTo(now()->startOfMinute());
        $afk->enable($user, 'Ушёл ужинать');
        $since = $user->fresh()->afk_since;
        $this->assertNotNull($since);

        $this->travel(5)->minutes();
        $afk->enable($user, 'Скоро буду');
        $this->assertTrue($since->equalTo($user->fresh()->afk_since));
        $this->assertSame('Скоро буду', $user->fresh()->afk_message);

        $this->assertTrue($afk->disable($user));
        $this->assertNull($user->fresh()->afk_since);
        $this->assertSame('Скоро буду', $user->fresh()->afk_message);
        $this->assertFalse($afk->disable($user));

        $this->assertSame(['chat.afk_enabled', 'chat.afk_enabled', 'chat.afk_disabled'], array_column($this->sent, 'key'));
        Event::assertDispatchedTimes(ChatAfkChanged::class, 3);
    }

    public function test_private_message_to_afk_player_gets_one_autoreply_per_sender_within_cooldown(): void
    {
        $sender = $this->user('Bob');
        $other = $this->user('Eve');
        $target = $this->user('Mage', afkSince: now()->subMinutes(75), afkMessage: 'Ушёл ужинать');
        $afk = app(ChatAfkService::class);

        $afk->autoReply($sender, $target);
        $afk->autoReply($sender, $target);
        $afk->autoReply($other, $target);
        $afk->autoReply($sender, $this->user('Online'));
        $afk->autoReply($sender, null);

        $this->assertSame([$sender->id, $other->id], array_column($this->sent, 'user'));
        $reply = $this->sent[0];
        $this->assertSame('chat.afk_autoreply', $reply['key']);
        $this->assertSame('Mage', $reply['params']['name']);
        $this->assertSame('Ушёл ужинать', $reply['params']['message']);
        $this->assertSame('1 ч. 15 мин.', $reply['params']['duration']['translations']['ru']);

        $this->travel(301)->seconds();
        $afk->autoReply($sender, $target);
        $this->assertCount(3, $this->sent);
    }

    public function test_any_action_clears_afk_but_background_requests_and_the_afk_command_do_not(): void
    {
        $passive = [
            ['GET', 'location'],
            ['POST', 'player.heartbeat'],
            ['POST', 'chat.afk.update'],
            ['POST', 'chat.send', ['message' => '/afk Ушёл']],
        ];
        foreach ($passive as $case) {
            $user = $this->user('Mage'.count($this->sent), afkSince: now()->subMinute());
            $this->runMiddleware($user, ...$case);
            $this->assertNotNull($user->fresh()->afk_since, implode(' ', [$case[0], $case[1]]));
        }

        foreach ([['POST', 'move-to'], ['POST', 'chat.send', ['message' => 'Я тут']], ['DELETE', 'chat.ignore.remove']] as $case) {
            $user = $this->user('Back'.$case[1], afkSince: now()->subMinute());
            $this->runMiddleware($user, ...$case);
            $this->assertNull($user->fresh()->afk_since, implode(' ', [$case[0], $case[1]]));
        }
    }

    /** @param  array<string, string>  $input */
    private function runMiddleware(User $user, string $method, string $routeName, array $input = []): void
    {
        $request = Request::create('/action', $method, $input);
        $route = (new Route($method, '/action', []))->name($routeName);
        $route->bind($request);
        $request->setRouteResolver(static fn (): Route => $route);
        $request->setUserResolver(static fn (): User => $user);

        app(ClearChatAfkOnActivity::class)->handle($request, static fn (): Response => new Response);
    }

    private function user(string $name, mixed $afkSince = null, ?string $afkMessage = null): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => $name,
            'afk_since' => $afkSince,
            'afk_message' => $afkMessage,
            'last_online_at' => now(),
        ]);

        return User::query()->withoutEagerLoads()->findOrFail($id);
    }
}
