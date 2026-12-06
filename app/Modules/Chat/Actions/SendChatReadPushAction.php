<?php

declare(strict_types=1);

namespace App\Modules\Chat\Actions;

use App\Actions\BaseAction;
use App\Modules\Push\Tasks\SendPushToUserTask;
use Illuminate\Support\Facades\Config;

final class SendChatReadPushAction extends BaseAction
{
    public function __construct(
        private readonly SendPushToUserTask $sendPushToUserTask,
    ) {
    }

    /**
     * Свои телефоны убирают уведомление о прочитанном чате
     */
    public function run(int $userId, int $chatId, int $lastReadMessageId): void
    {
        $this->sendPushToUserTask->run($userId, [
            'type'                 => 'chat.read',
            'chat_id'              => (string)$chatId,
            'last_read_message_id' => (string)$lastReadMessageId,
        ], Config::integer('push.chat_ttl'));
    }
}
