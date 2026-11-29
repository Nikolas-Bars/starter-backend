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
     * Сервер сигнализации закроет все открытые сокеты пользователя.
     * Без $reconnect (бан, сброс пароля) — кодом 4401: клиент не переподключается и выходит.
     * С $reconnect (смена пароля) — клиенты переподключаются: у кого токен отозван, получат 401 на билет
     * и выйдут, а устройство, где пароль меняли, останется в сети.
     */
    public function run(int $userId, bool $reconnect = false): void
    {
        $this->realtimeBus->publish([$userId], MessageRouter::DISCONNECT_USER_EVENT, ['reconnect' => $reconnect]);
    }
}
