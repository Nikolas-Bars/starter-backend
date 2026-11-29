<?php

declare(strict_types=1);

namespace App\Modules\Call\Tasks;

use App\Modules\Call\WebSockets\MessageRouter;
use App\Services\RealtimeBus;
use App\Tasks\BaseTask;

final class DisconnectUserTask extends BaseTask
{
    public function __construct(
        private readonly RealtimeBus $realtimeBus,
    ) {
    }

    /**
     * Сервер сигнализации закроет все открытые сокеты пользователя с кодом 4401 (например, после бана):
     * клиент не переподключается, а следующий запрос к API получит 401
     */
    public function run(int $userId): void
    {
        $this->realtimeBus->publish([$userId], MessageRouter::DISCONNECT_USER_EVENT, []);
    }
}
