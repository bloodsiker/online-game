<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Chat;

use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\Services\ChatMessageTranslator;
use App\Modules\Chat\Application\UseCases\GetMessages;
use App\Modules\Chat\Domain\Enums\ChatChannel;
use App\Modules\Chat\Domain\Enums\ChatMessageType;
use App\Modules\Chat\Domain\Models\ChatMessage;
use App\Modules\Chat\Domain\Repositories\ChatMessageRepositoryInterface;
use App\Modules\Chat\Application\Services\MessageRenderer;
use App\Modules\User\Application\Services\GameSettingsService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class ChatMessageExpirationTest extends TestCase
{
    public function test_system_messages_expire_after_thirty_minutes(): void
    {
        $message = $this->message(ChatChannel::System, ChatMessageType::System);

        $dto = $this->getMessage($message, ChatChannel::Main);

        $this->assertSame('2026-08-30T12:30:00+00:00', $dto->expires_at);
    }

    public function test_world_event_messages_expire_after_thirty_minutes(): void
    {
        $message = $this->message(ChatChannel::System, ChatMessageType::WorldEvent);

        $dto = $this->getMessage($message, ChatChannel::Main);

        $this->assertSame('2026-08-30T12:30:00+00:00', $dto->expires_at);
    }

    public function test_appearance_messages_expire_after_two_hours_and_preserve_markup(): void
    {
        $message = $this->message(ChatChannel::System, ChatMessageType::Appearance);
        $message->translation_key = 'chat.appearance_rich_notice';
        $message->translation_params = ['ru' => ['Дар: ', new LocalizedChatMessage('chat.appearance_item_link', [
            'url' => '/item/info/s/80', 'name' => 'Свиток', 'color' => '#339900',
        ])], 'uk' => []];
        // Persisted payload contains nested arrays, not PHP objects.
        $message->translation_params = (new LocalizedChatMessage('chat.appearance_rich_notice', $message->translation_params))->payload()['params'];
        $dto = $this->getMessage($message, ChatChannel::Main);
        $this->assertSame('2026-08-30T14:00:00+00:00', $dto->expires_at);
        $this->assertStringContainsString('href="/item/info/s/80"', $dto->content);
        $this->assertStringContainsString('color: #339900;', $dto->content);
    }

    public function test_private_messages_expire_in_mixed_channels_but_remain_in_private_history(): void
    {
        $message = $this->message(ChatChannel::Private, ChatMessageType::Private);

        $this->assertSame(
            '2026-08-30T12:10:00+00:00',
            $this->getMessage($message, ChatChannel::Main)->expires_at,
        );
        $this->assertNull($this->getMessage($message, ChatChannel::Private)->expires_at);
    }

    private function getMessage(ChatMessage $message, ChatChannel $viewChannel): object
    {
        $repository = Mockery::mock(ChatMessageRepositoryInterface::class);
        $repository->shouldReceive('getForChannel')
            ->once()
            ->with(Mockery::type(User::class), $viewChannel, null, 60)
            ->andReturn([$message]);

        $user = new User;
        $user->id = 99;

        // Только своя SQLite в памяти, никогда не база игры.
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        if (! Schema::hasTable('user_game_settings')) {
            Schema::create('user_game_settings', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->json('settings');
            });
        }

        return (new GetMessages($repository, new MessageRenderer, app(ChatMessageTranslator::class), new GameSettingsService))->execute($user, $viewChannel)[0];
    }

    private function message(ChatChannel $channel, ChatMessageType $type): ChatMessage
    {
        $message = (new ChatMessage)->forceFill([
            'id' => 1,
            'channel' => $channel->value,
            'type' => $type->value,
            'user_id' => null,
            'target_user_id' => null,
            'message' => 'Тест',
            'created_at' => Carbon::parse('2026-08-30 12:00:00', 'UTC'),
        ]);
        $message->setRelation('sender', null);
        $message->setRelation('target', null);

        return $message;
    }
}
