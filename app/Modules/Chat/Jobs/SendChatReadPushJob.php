<?php

declare(strict_types=1);

namespace App\Modules\Chat\Jobs;

use App\Jobs\BaseJob;
use App\Modules\Chat\Actions\SendChatReadPushAction;

/**
 * Прочитал на одном устройстве — уведомления о чате убираются с остальных
 */
final class SendChatReadPushJob extends BaseJob
{
    public int $tries = 1;

    public function __construct(
        public readonly int $userId,
        public readonly int $chatId,
        public readonly int $lastReadMessageId,
    ) {
    }

    public function handle(SendChatReadPushAction $action): void
    {
        $action->run($this->userId, $this->chatId, $this->lastReadMessageId);
    }
}
