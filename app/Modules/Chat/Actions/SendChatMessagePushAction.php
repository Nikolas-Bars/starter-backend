<?php

declare(strict_types=1);

namespace App\Modules\Chat\Actions;

use App\Actions\BaseAction;
use App\Modules\Chat\Enums\ChatMessageTypeEnum;
use App\Modules\Chat\Models\ChatMessage;
use App\Modules\Chat\Tasks\FindChatMessageWithAttachmentsTask;
use App\Modules\Chat\Tasks\ListChatParticipantsTask;
use App\Modules\Push\Tasks\SendPushToUserTask;
use App\Modules\User\Tasks\FindUserByIdTask;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;

final class SendChatMessagePushAction extends BaseAction
{
    /**
     * Текст в push не длиннее: data-сообщение FCM ограничено 4 КБ
     */
    public const MAX_TEXT_LENGTH = 300;

    public function __construct(
        private readonly FindChatMessageWithAttachmentsTask $findChatMessageWithAttachmentsTask,
        private readonly ListChatParticipantsTask           $listChatParticipantsTask,
        private readonly FindUserByIdTask                   $findUserByIdTask,
        private readonly SendPushToUserTask                 $sendPushToUserTask,
    ) {
    }

    /**
     * Будит телефоны собеседников новым сообщением: приложение покажет уведомление, если оно не на экране.
     * Сообщение могли удалить, пока задание ждало очереди, — тогда не сообщаем.
     */
    public function run(int $messageId): void
    {
        $message = $this->findChatMessageWithAttachmentsTask->run($messageId);

        if ($message === null || $message->type !== ChatMessageTypeEnum::Text) {
            return;
        }

        $author = $this->findUserByIdTask->run($message->user_id);

        foreach ($this->listChatParticipantsTask->run($message->chat_id) as $member) {
            if ($member->user_id === $message->user_id) {
                continue;
            }

            $this->sendPushToUserTask->run($member->user_id, [
                'type'        => 'chat.message',
                'chat_id'     => (string)$message->chat_id,
                'message_id'  => (string)$message->id,
                'sender_id'   => (string)$message->user_id,
                'sender_name' => $author->name ?? '',
                'text'        => $this->preview($message, $member->user->locale),
                // Миллисекунды Unix: время в уведомлении — когда написали, а не когда дошло
                'sent_at' => (string)($message->created_at?->getTimestampMs() ?? 0),
            ], Config::integer('push.chat_ttl'));
        }
    }

    /**
     * Текст или подпись; без них — что за файлы, на языке получателя
     */
    private function preview(ChatMessage $message, string $locale): string
    {
        $parts = [];
        $first = $message->attachments->first();

        if ($first !== null) {
            $parts[] = $message->attachments->count() === 1
                ? __('messages.chat_push.' . $first->kind->value, [], $locale)
                : __('messages.chat_push.files', ['count' => $message->attachments->count()], $locale);
        }

        if ($message->body !== '') {
            $parts[] = $message->body;
        }

        if ($message->forwarded_from_name !== null) {
            \array_unshift($parts, __('messages.chat_push.forwarded', [], $locale));
        }

        return Str::limit(\implode(' · ', $parts), self::MAX_TEXT_LENGTH);
    }
}
