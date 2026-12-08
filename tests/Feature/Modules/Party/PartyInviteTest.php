<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Party;

use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\Services\ChatMessageTranslator;
use App\Modules\Chat\Domain\Models\ChatMessage;
use App\Modules\Party\Application\Services\PartyService;
use App\Modules\Party\Infrastructure\Persistence\Models\PartyInvite;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PartyInviteTest extends TestCase
{
    private User $leader;

    private User $candidate;

    private int $partyId;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        (require database_path('migrations/2026_10_10_000000_create_user_profiles_table.php'))->up();
        $this->createTables();

        $leaderPlayerId = DB::table('players')->insertGetId(['lvl' => 5]);
        $candidatePlayerId = DB::table('players')->insertGetId(['lvl' => 4]);
        $this->leader = User::query()->create(['name' => 'Лидер']);
        $this->leader->player_id = $leaderPlayerId;
        $this->leader->save();
        $this->candidate = User::query()->create(['name' => 'Кандидат']);
        $this->candidate->player_id = $candidatePlayerId;
        $this->candidate->save();

        $this->partyId = (int) DB::table('parties')->insertGetId([
            'leader_user_id' => $this->leader->id,
            'invite_code' => 'abc123',
            'max_players' => 5,
            'status' => 'open',
        ]);
        DB::table('party_members')->insert([
            'party_id' => $this->partyId,
            'user_id' => $this->leader->id,
        ]);

        Auth::setUser($this->leader);
    }

    public function test_invite_creates_pending_invite_and_private_chat_message_only_for_candidate(): void
    {
        $invited = app(PartyService::class)->invite($this->partyId, (int) $this->candidate->id);

        $this->assertSame($this->candidate->id, $invited->id);

        // Игрок ещё НЕ в группе
        $this->assertSame(
            1,
            DB::table('party_members')->where('party_id', $this->partyId)->count(),
            'Приглашённый не должен попадать в группу до принятия',
        );

        // Приглашение в статусе pending
        $invite = PartyInvite::query()->sole();
        $this->assertSame(PartyInvite::STATUS_PENDING, $invite->status);
        $this->assertSame($this->candidate->id, (int) $invite->invited_user_id);
        $this->assertSame($this->leader->id, (int) $invite->inviter_user_id);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $invite->uuid);

        // Сообщение в чате адресовано только кандидату
        $messages = ChatMessage::query()->get();
        $this->assertSame(1, $messages->count());
        $this->assertSame($this->candidate->id, (int) $messages[0]->target_user_id);
        $this->assertSame('party_invite', $messages[0]->type->value);
        $this->assertStringContainsString('приглашает вас в группу', $this->renderMessage($messages[0]));
        $this->assertStringContainsString('<b>Лидер</b></a> [5]', $this->renderMessage($messages[0]));
        $this->assertStringContainsString('chatOpenUserInfo('.$this->leader->id.'); return false;', $this->renderMessage($messages[0]));
        $this->assertStringContainsString('player_info.gif', $this->renderMessage($messages[0]));
        $this->assertStringContainsString('Принять', $this->renderMessage($messages[0]));
        $this->assertSame(2, substr_count($this->renderMessage($messages[0]), 'party-invite-action'));
        $this->assertStringContainsString($invite->uuid, $this->renderMessage($messages[0]));
        $this->assertStringNotContainsString('/party/accept/'.$invite->id.'"', $this->renderMessage($messages[0]));
        $this->assertSame($messages[0]->id, (int) $invite->chat_message_id);
    }

    public function test_repeated_invite_refreshes_single_pending_row(): void
    {
        $service = app(PartyService::class);
        $service->invite($this->partyId, (int) $this->candidate->id);
        $firstUuid = PartyInvite::query()->sole()->uuid;
        $service->invite($this->partyId, (int) $this->candidate->id);

        $this->assertSame(1, PartyInvite::query()->count());
        $this->assertNotSame($firstUuid, PartyInvite::query()->sole()->uuid);
    }

    public function test_create_party_requests_immediate_chat_channel_refresh(): void
    {
        $response = $this->withoutMiddleware()->actingAs($this->candidate)->post(route('party.create'), [
            'max_size' => 5,
        ]);

        $response
            ->assertRedirect(route('who.party'))
            ->assertSessionHas('party_success', 'Группа создана.');

        $candidatePartyId = DB::table('party_members')
            ->where('user_id', $this->candidate->id)
            ->value('party_id');

        $this->assertNotNull($candidatePartyId);
        $this->assertDatabaseHas('parties', [
            'id' => $candidatePartyId,
            'leader_user_id' => $this->candidate->id,
            'status' => 'open',
        ]);
    }

    public function test_accept_adds_member_and_notifies_party_in_chat(): void
    {
        $service = app(PartyService::class);
        $service->invite($this->partyId, (int) $this->candidate->id);
        $invite = PartyInvite::query()->sole();
        $inviteMessageId = $invite->chat_message_id;

        Auth::setUser($this->candidate);
        $service->acceptInvite($this->candidate, $invite->uuid);

        // Оба участника
        $members = DB::table('party_members')->where('party_id', $this->partyId)->pluck('user_id');
        $this->assertEqualsCanonicalizing([$this->leader->id, $this->candidate->id], $members->all());
        $this->assertSame(PartyInvite::STATUS_ACCEPTED, $invite->fresh()->status);
        $this->assertNull($invite->fresh()->chat_message_id);
        $this->assertDatabaseMissing('chat_messages', ['id' => $inviteMessageId]);

        // Сообщение о вступлении пишется в канал группы.
        $joinMessages = ChatMessage::query()
            ->where('translation_key', 'chat.party_joined')
            ->get();
        $this->assertCount(1, $joinMessages);
        $this->assertSame('party', $joinMessages[0]->channel->value);
        $this->assertSame('party_notice', $joinMessages[0]->type->value);
        $this->assertSame($this->partyId, (int) $joinMessages[0]->party_id);
        $this->assertNull($joinMessages[0]->target_user_id);
        $this->assertStringContainsString('<b>Кандидат</b></a> [4]', $this->renderMessage($joinMessages[0]));
        $this->assertStringContainsString('chatOpenUserInfo('.$this->candidate->id.'); return false;', $this->renderMessage($joinMessages[0]));

        // Чужой пользователь не может принять чужое приглашение
        $third = User::query()->create(['name' => 'Третий']);
        Auth::setUser($third);
        $this->expectException(\RuntimeException::class);
        $service->acceptInvite($third, $invite->uuid);
    }

    public function test_leave_sends_left_message_to_remaining_members(): void
    {
        $service = app(PartyService::class);
        $service->invite($this->partyId, (int) $this->candidate->id);
        $invite = PartyInvite::query()->sole();

        Auth::setUser($this->candidate);
        $service->acceptInvite($this->candidate, $invite->uuid);

        ChatMessage::query()->delete();

        Auth::setUser($this->candidate);
        $service->leave($this->partyId);

        $this->assertSame(
            1,
            DB::table('party_members')->where('party_id', $this->partyId)->count(),
        );

        $leftMessages = ChatMessage::query()->where('translation_key', 'chat.party_left')->get();
        $this->assertSame(1, $leftMessages->count());
        $this->assertSame($this->leader->id, (int) $leftMessages[0]->target_user_id);
        $this->assertSame('party_notice', $leftMessages[0]->type->value);
        $this->assertStringContainsString('<b>Кандидат</b></a> [4]', $this->renderMessage($leftMessages[0]));
        $this->assertStringContainsString('chatOpenUserInfo('.$this->candidate->id.'); return false;', $this->renderMessage($leftMessages[0]));
    }

    public function test_kick_sends_notice_to_party_channel(): void
    {
        $service = app(PartyService::class);
        $service->invite($this->partyId, (int) $this->candidate->id);
        $invite = PartyInvite::query()->sole();

        Auth::setUser($this->candidate);
        $service->acceptInvite($this->candidate, $invite->uuid);
        ChatMessage::query()->delete();

        Auth::setUser($this->leader);
        $service->kick($this->partyId, (int) $this->candidate->id);

        $message = ChatMessage::query()->where('translation_key', 'chat.party_kicked')->sole();
        $this->assertSame('party', $message->channel->value);
        $this->assertSame('party_notice', $message->type->value);
        $this->assertSame($this->partyId, (int) $message->party_id);
        $this->assertStringContainsString('<b>Кандидат</b></a> [4]', $this->renderMessage($message));
        $this->assertStringContainsString('chatOpenUserInfo('.$this->candidate->id.'); return false;', $this->renderMessage($message));
        $this->assertDatabaseHas('chat_messages', [
            'target_user_id' => $this->candidate->id,
            'translation_key' => 'chat.party_you_kicked',
            'type' => 'party_notice',
        ]);
    }

    public function test_decline_removes_the_original_invitation_from_chat(): void
    {
        $service = app(PartyService::class);
        $service->invite($this->partyId, (int) $this->candidate->id);
        $invite = PartyInvite::query()->sole();
        $inviteMessageId = $invite->chat_message_id;

        Auth::setUser($this->candidate);
        $service->declineInvite($this->candidate, $invite->uuid);

        $this->assertSame(PartyInvite::STATUS_DECLINED, $invite->fresh()->status);
        $this->assertNull($invite->fresh()->chat_message_id);
        $this->assertDatabaseMissing('chat_messages', ['id' => $inviteMessageId]);
        $this->assertDatabaseHas('chat_messages', [
            'party_id' => $this->partyId,
            'type' => 'party_notice',
        ]);
        $declineMessage = ChatMessage::query()->where('translation_key', 'chat.party_declined')->sole();
        $this->assertStringContainsString('<b>Кандидат</b></a> [4]', $this->renderMessage($declineMessage));
        $this->assertStringContainsString('chatOpenUserInfo('.$this->candidate->id.'); return false;', $this->renderMessage($declineMessage));
    }

    private function renderMessage(ChatMessage $message): string
    {
        return app(ChatMessageTranslator::class)->render(
            new LocalizedChatMessage($message->translation_key, $message->translation_params), 'ru',
        );
    }

    private function createTables(): void
    {
        foreach (['users', 'players', 'parties', 'party_members', 'party_invites', 'chat_messages'] as $t) {
            Schema::dropIfExists($t);
        }

        Schema::create('users', function (Blueprint $t): void {
            $t->increments('id');
            $t->string('name');
            $t->unsignedInteger('player_id')->nullable();
            $t->boolean('is_admin')->default(0);
            $t->unsignedInteger('warehouse_count')->default(50);
            $t->unsignedInteger('bag_count')->default(25);
            $t->unsignedInteger('slot_count')->default(3);
            $t->unsignedInteger('location_id')->nullable();
            $t->timestamps();
        });
        Schema::create('players', function (Blueprint $t): void {
            $t->increments('id');
            $t->unsignedInteger('lvl')->default(1);
        });
        Schema::create('parties', function (Blueprint $t): void {
            $t->increments('id');
            $t->unsignedInteger('leader_user_id');
            $t->string('invite_code', 16);
            $t->unsignedTinyInteger('max_players')->default(4);
            $t->string('status')->default('open');
            $t->timestamps();
        });
        Schema::create('party_members', function (Blueprint $t): void {
            $t->increments('id');
            $t->unsignedInteger('party_id');
            $t->unsignedInteger('user_id');
            $t->boolean('is_ready')->default(0);
            $t->timestamps();
        });
        Schema::create('party_invites', function (Blueprint $t): void {
            $t->increments('id');
            $t->unsignedInteger('party_id');
            $t->unsignedInteger('inviter_user_id');
            $t->unsignedInteger('invited_user_id');
            $t->uuid('uuid')->unique();
            $t->unsignedInteger('chat_message_id')->nullable();
            $t->string('status')->default('pending');
            $t->timestamps();
        });
        Schema::create('chat_messages', function (Blueprint $t): void {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->string('channel');
            $t->unsignedInteger('target_user_id')->nullable();
            $t->unsignedInteger('clan_id')->nullable();
            $t->unsignedInteger('map_id')->nullable();
            $t->unsignedInteger('party_id')->nullable();
            $t->text('message');
            $t->string('translation_key')->nullable();
            $t->json('translation_params')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->string('type');
            $t->timestamps();
        });
    }
}
