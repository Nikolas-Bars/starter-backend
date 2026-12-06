<?php

declare(strict_types=1);

namespace App\Modules\Chat\Jobs;

use App\Jobs\BaseJob;
use App\Modules\Chat\Actions\SendChatMessagePushAction;

/**
 * Push о новом сообщении — в очереди: запрос к FCM не задерживает ответ автору
 */
final class SendChatMessagePushJob extends BaseJob
{
    public int $tries = 2;

    public function __construct(
        public readonly int $messageId,
    ) {
    }

    public function handle(SendChatMessagePushAction $action): void
    {
        $action->run($this->messageId);
    }
}
