<?php

declare(strict_types=1);

namespace App\Modules\Chat\Tests\Unit;

use App\Modules\Chat\Actions\SendChatMessagePushAction;
use App\Modules\Chat\Actions\SendChatReadPushAction;
use App\Modules\Chat\Models\Chat;
use App\Modules\Chat\Models\ChatAttachment;
use App\Modules\Chat\Models\ChatMessage;
use App\Modules\Push\Models\PushDevice;
use App\Modules\User\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\FakeFirebase;
use Tests\TestCase;

final class SendChatMessagePushActionTest extends TestCase
{
    public function testWakesOtherMembersWithSenderAndText(): void
    {
        FakeFirebase::enable();
        $maria = User::factory()->create(['name' => 'Мария']);
        $ivan  = User::factory()->create(['locale' => 'ru']);
        PushDevice::factory()->create(['user_id' => $ivan->id, 'token' => 'ivan-phone']);
        PushDevice::factory()->create(['user_id' => $maria->id, 'token' => 'maria-phone']);
        $chat    = Chat::factory()->between($maria, $ivan)->create();
        $message = ChatMessage::factory()->inChat($chat, $maria)->create(['body' => 'Вечером созвонимся?']);

        $this->app->make(SendChatMessagePushAction::class)->run($message->id);

        Http::assertSent(static fn(Request $request): bool => ($request['message']['token'] ?? null) === 'ivan-phone'
            && $request['message']['data']['type'] === 'chat.message'
            && $request['message']['data']['chat_id'] === (string)$chat->id
            && $request['message']['data']['message_id'] === (string)$message->id
            && $request['message']['data']['sender_name'] === 'Мария'
            && $request['message']['data']['text'] === 'Вечером созвонимся?');
        // Автору о своём сообщении не сообщаем
        Http::assertNotSent(static fn(Request $request): bool => ($request['message']['token'] ?? null) === 'maria-phone');
    }

    public function testFilesAreDescribedInRecipientLanguageAndLongTextIsCut(): void
    {
        FakeFirebase::enable();
        $maria = User::factory()->create();
        $minh  = User::factory()->create(['locale' => 'vi']);
        PushDevice::factory()->create(['user_id' => $minh->id, 'token' => 'minh-phone']);
        $chat    = Chat::factory()->between($maria, $minh)->create();
        $message = ChatMessage::factory()->inChat($chat, $maria)->create(['body' => \str_repeat('а', 500)]);
        ChatAttachment::factory()->image()->create(['user_id' => $maria->id, 'message_id' => $message->id]);

        $this->app->make(SendChatMessagePushAction::class)->run($message->id);

        Http::assertSent(static function (Request $request): bool {
            $text = (string)($request['message']['data']['text'] ?? '');

            return \str_starts_with($text, '📷 Ảnh · ааа')
                && \mb_strlen($text) <= SendChatMessagePushAction::MAX_TEXT_LENGTH + 3;
        });
    }

    public function testDeletedMessageIsNotAnnounced(): void
    {
        FakeFirebase::enable();

        $this->app->make(SendChatMessagePushAction::class)->run(999_999);

        Http::assertNotSent(static fn(Request $request): bool => \str_contains($request->url(), 'messages:send'));
    }

    public function testReadPushGoesToOwnDevices(): void
    {
        FakeFirebase::enable();
        $ivan = User::factory()->create();
        PushDevice::factory()->create(['user_id' => $ivan->id, 'token' => 'ivan-phone']);

        $this->app->make(SendChatReadPushAction::class)->run($ivan->id, 7, 42);

        Http::assertSent(static fn(Request $request): bool => ($request['message']['token'] ?? null) === 'ivan-phone'
            && $request['message']['data'] === ['type' => 'chat.read', 'chat_id' => '7', 'last_read_message_id' => '42']);
    }
}
