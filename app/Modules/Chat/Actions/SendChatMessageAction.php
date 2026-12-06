<?php

declare(strict_types=1);

namespace App\Modules\Chat\Actions;

use App\Actions\BaseAction;
use App\Modules\Chat\DTO\SendChatMessageDTO;
use App\Modules\Chat\Exceptions\ChatAttachmentNotFoundException;
use App\Modules\Chat\Exceptions\ChatNotFoundException;
use App\Modules\Chat\Jobs\SendChatMessagePushJob;
use App\Modules\Chat\Models\ChatMessage;
use App\Modules\Chat\Tasks\AppendChatMessageTask;
use App\Modules\Chat\Tasks\AttachChatAttachmentsTask;
use App\Modules\Chat\Tasks\FindChatMemberTask;
use App\Modules\Chat\Tasks\FindChatMessageByClientIdTask;
use App\Modules\Chat\Tasks\FindChatTask;
use App\Modules\Chat\Tasks\NotifyChatMessageTask;
use App\Modules\Chat\Tasks\UpdateLastReadMessageTask;
use App\Modules\User\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class SendChatMessageAction extends BaseAction
{
    public const EVENT = 'chat.message';

    public function __construct(
        private readonly FindChatMemberTask            $findChatMemberTask,
        private readonly FindChatTask                  $findChatTask,
        private readonly FindChatMessageByClientIdTask $findChatMessageByClientIdTask,
        private readonly AppendChatMessageTask         $appendChatMessageTask,
        private readonly AttachChatAttachmentsTask     $attachChatAttachmentsTask,
        private readonly UpdateLastReadMessageTask     $updateLastReadMessageTask,
        private readonly NotifyChatMessageTask         $notifyChatMessageTask,
    ) {
    }

    /**
     * Сохраняет сообщение и рассылает его участникам чата (событие chat.message).
     * Повтор с тем же client_id возвращает уже сохранённое сообщение и ничего не рассылает.
     * Файлы, которые ещё обрабатываются, придут потом событием chat.attachment. Собеседник с другим языком
     * получит chat.message вместе с переводом (NotifyChatMessageTask), автор — перевод событием chat.message_translated.
     *
     * @throws ChatNotFoundException
     * @throws ChatAttachmentNotFoundException
     */
    public function run(User $user, int $chatId, SendChatMessageDTO $dto): ChatMessage
    {
        $member = $this->findChatMemberTask->run($chatId, $user->id);
        $chat   = $member === null ? null : $this->findChatTask->run($chatId);

        if ($member === null || $chat === null) {
            throw new ChatNotFoundException();
        }

        $existing = $this->findChatMessageByClientIdTask->run($user->id, $dto->client_id);

        if ($existing !== null) {
            return $existing;
        }

        try {
            $message = DB::transaction(function () use ($chat, $member, $user, $dto): ChatMessage {
                $message = $this->appendChatMessageTask->run($chat, $user->id, $dto->client_id, $dto->body);

                if ($dto->attachment_ids !== []) {
                    $message->setRelation('attachments', $this->attachChatAttachmentsTask->run($message, $user->id, $dto->attachment_ids));
                }

                // Своё сообщение автор уже прочитал
                $this->updateLastReadMessageTask->run($member, $message->id);

                return $message;
            });
        } catch (UniqueConstraintViolationException $exception) {
            // Тот же запрос пришёл повторно и успел сохраниться раньше
            return $this->findChatMessageByClientIdTask->run($user->id, $dto->client_id) ?? throw $exception;
        }

        $this->notifyChatMessageTask->run($message, self::EVENT);
        // Собеседнику, у которого приложение закрыто, — уведомление на телефон
        dispatch(new SendChatMessagePushJob($message->id));

        return $message;
    }
}
