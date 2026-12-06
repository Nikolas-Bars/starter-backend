<?php

declare(strict_types=1);

namespace App\Modules\Call\WebSockets;

use App\Modules\Call\Actions\AuthenticateWebSocketAction;
use App\Modules\Call\Actions\FinishStaleCallsAction;
use App\Modules\EventLog\DTO\EventDTO;
use App\Modules\EventLog\Tasks\RecordEventTask;
use App\Services\ClientInfo;
use App\Services\Translator;
use Closure;
use Illuminate\Support\Facades\Config;
use RuntimeException;
use Socket;
use Throwable;

/**
 * WebSocket-сервер сигнализации: один процесс, неблокирующие сокеты и socket_select.
 * Медиа (видео и звук) через сервер не идут — только короткие JSON-сообщения.
 */
final class Server
{
    private const READ_CHUNK = 65536;

    private const HOUSEKEEPING_INTERVAL = 1.0;

    /**
     * select ждёт не дольше 0,1 с: столько максимум лежит в RealtimeBus событие от API
     */
    private const SELECT_TIMEOUT_US = 100_000;

    /**
     * Сколько секунд даём клиенту на рукопожатие
     */
    private const HANDSHAKE_TIMEOUT = 10.0;

    private const CLOSE_GOING_AWAY = 1001;

    private ?Socket $listener = null;

    private bool $running = false;

    private int $nextConnectionId = 1;

    private float $lastHousekeepingAt = 0.0;

    /**
     * @var array<int, Socket> id соединения => сокет
     */
    private array $sockets = [];

    /**
     * @var array<int, Connection> spl_object_id(сокета) => соединение
     */
    private array $connectionsBySocket = [];

    /**
     * @var Closure(string): void
     */
    private Closure $log;

    public function __construct(
        private readonly ConnectionRegistry          $registry,
        private readonly MessageRouter               $router,
        private readonly Handshake                   $handshake,
        private readonly FrameCodec                  $codec,
        private readonly AuthenticateWebSocketAction $authenticateWebSocketAction,
        private readonly FinishStaleCallsAction      $finishStaleCallsAction,
        private readonly RecordEventTask             $recordEventTask,
    ) {
        $this->log = static function (string $line): void {
        };
    }

    /**
     * Блокирует процесс до SIGTERM/SIGINT.
     *
     * @param Closure(string): void $log
     */
    public function run(string $host, int $port, Closure $log): void
    {
        $listener = $this->listen($host, $port);

        $this->log      = $log;
        $this->listener = $listener;
        $this->running  = true;

        \pcntl_async_signals(true);
        \pcntl_signal(SIGTERM, $this->stop(...));
        \pcntl_signal(SIGINT, $this->stop(...));

        $stale = $this->finishStaleCallsAction->run();
        ($this->log)(\sprintf('Сервер сигнализации слушает ws://%s:%d (закрыто незавершённых звонков: %d)', $host, $port, $stale));

        // В журнале видно перезапуски сервера: все сокеты в этот момент рвутся
        $this->recordServer('ws.server_started', ['finished_stale_calls' => $stale]);

        while ($this->running) {
            $this->tick($listener);
        }

        $this->recordServer('ws.server_stopped', ['connections' => \count($this->registry->all())]);
        $this->shutdown();
        ($this->log)('Сервер сигнализации остановлен');
    }

    public function stop(): void
    {
        $this->running = false;
    }

    private function tick(Socket $listener): void
    {
        $read  = [$listener, ...\array_values($this->sockets)];
        $write = [];

        foreach ($this->registry->all() as $connection) {
            if ($connection->hasOutbound() && isset($this->sockets[$connection->id])) {
                $write[] = $this->sockets[$connection->id];
            }
        }

        $except  = null;
        $changed = @\socket_select($read, $write, $except, 0, self::SELECT_TIMEOUT_US);

        if ($changed === false) {
            // Сигнал прерывает select — это штатная остановка, а не ошибка
            if (\socket_last_error() !== SOCKET_EINTR) {
                ($this->log)('socket_select: ' . \socket_strerror(\socket_last_error()));
            }

            \socket_clear_error();

            return;
        }

        foreach ($read as $socket) {
            if ($socket === $listener) {
                $this->acceptClient($listener);
                continue;
            }

            $connection = $this->connectionsBySocket[\spl_object_id($socket)] ?? null;

            if ($connection !== null) {
                $this->readFrom($connection, $socket);
            }
        }

        foreach ($write as $socket) {
            $connection = $this->connectionsBySocket[\spl_object_id($socket)] ?? null;

            if ($connection !== null) {
                $this->flush($connection, $socket);
            }
        }

        $this->flushRealtime();
        $this->housekeeping(\microtime(true));
    }

    private function flushRealtime(): void
    {
        try {
            $this->router->flushRealtime(Config::integer('realtime.batch_size'));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function listen(string $host, int $port): Socket
    {
        $socket = \socket_create(AF_INET, SOCK_STREAM, SOL_TCP);

        if ($socket === false) {
            throw new RuntimeException('socket_create: ' . \socket_strerror(\socket_last_error()));
        }

        \socket_set_option($socket, SOL_SOCKET, SO_REUSEADDR, 1);

        if (!@\socket_bind($socket, $host, $port) || !\socket_listen($socket, 128)) {
            throw new RuntimeException(\sprintf('Не удалось занять %s:%d — %s', $host, $port, \socket_strerror(\socket_last_error($socket))));
        }

        \socket_set_nonblock($socket);

        return $socket;
    }

    private function acceptClient(Socket $listener): void
    {
        $socket = @\socket_accept($listener);

        if ($socket === false) {
            return;
        }

        \socket_set_nonblock($socket);
        \socket_set_option($socket, SOL_TCP, TCP_NODELAY, 1);

        $connection = new Connection($this->nextConnectionId++, $this->codec, \microtime(true));

        $this->sockets[$connection->id]                     = $socket;
        $this->connectionsBySocket[\spl_object_id($socket)] = $connection;
        $this->registry->add($connection);
    }

    private function readFrom(Connection $connection, Socket $socket): void
    {
        $data = @\socket_read($socket, self::READ_CHUNK);

        // select сказал «есть данные», а прочитать нечего — клиент закрыл соединение
        if ($data === false || $data === '') {
            // '' — клиент закрыл TCP без кадра закрытия; false — сеть оборвалась
            $connection->closedBy ??= $data === '' ? 'client' : 'network';
            $this->disconnect($connection);

            return;
        }

        $connection->inbound .= $data;
        $connection->lastActivityAt = \microtime(true);

        try {
            if (!$connection->upgraded && !$this->upgrade($connection)) {
                return;
            }

            while (!$connection->closing) {
                $frame = $this->codec->decode($connection->inbound);

                if ($frame === null) {
                    break;
                }

                $this->handleFrame($connection, $frame);
            }
        } catch (ProtocolException $exception) {
            $connection->close($exception->getCode(), $exception->getMessage());
        }
    }

    /**
     * @return bool Можно ли разбирать кадры дальше
     */
    private function upgrade(Connection $connection): bool
    {
        try {
            $request = $this->handshake->parse($connection->inbound);
        } catch (ProtocolException $exception) {
            $this->rejectHandshake($connection, $exception->getCode(), $exception->getMessage());

            return false;
        }

        if ($request === null) {
            return false;
        }

        if (!$this->isOriginAllowed($request->header('origin'))) {
            $this->rejectHandshake($connection, 403, 'Origin not allowed');
            // Например, сборка приложения с другим Origin: сокет не откроется никогда
            $this->record($connection, 'ws.rejected', EventDTO::LEVEL_WARN, ['status' => 403, 'origin' => \mb_substr($request->header('origin') ?? '', 0, 100)]);

            return false;
        }

        $connection->inbound = \substr($connection->inbound, $request->length);
        $connection->queueRaw($this->handshake->accept($request));
        $connection->upgraded   = true;
        $connection->deviceId   = ClientInfo::deviceId($request->query('device'));
        $connection->appVersion = self::appVersion($request->query('v'));
        $connection->ip         = self::clientIp($request);

        // Рукопожатие завершаем и при неверном билете: так браузер получит код закрытия 4401
        // и поймёт, что переподключаться бессмысленно (ответ 401 на рукопожатие JS не видит)
        $user = $this->authenticateWebSocketAction->run($request->query('ticket') ?? '');

        if ($user === null) {
            $connection->close(Connection::CLOSE_UNAUTHORIZED, 'Unauthorized');
            // Билет неверный, истёк (живёт полминуты), уже использован или пользователь заблокирован
            $this->record($connection, 'ws.auth_failed', EventDTO::LEVEL_WARN, ['code' => Connection::CLOSE_UNAUTHORIZED]);

            return false;
        }

        $this->registry->authenticate($connection, $user);
        $this->router->connected($connection);
        $this->record($connection, 'ws.connected', EventDTO::LEVEL_INFO, ['connection_id' => $connection->id]);

        return true;
    }

    private function rejectHandshake(Connection $connection, int $status, string $reason): void
    {
        $connection->queueRaw($this->handshake->reject($status, $reason));
        $connection->close();
    }

    private function isOriginAllowed(?string $origin): bool
    {
        /** @var list<string> $allowed */
        $allowed = Config::array('calls.websocket.allowed_origins');

        return $allowed === [] || ($origin !== null && \in_array($origin, $allowed, true));
    }

    /**
     * @throws ProtocolException
     */
    private function handleFrame(Connection $connection, Frame $frame): void
    {
        switch ($frame->opcode) {
            case Frame::PING:
                $connection->sendFrame(Frame::PONG, $frame->payload);

                return;
            case Frame::PONG:
                return;
            case Frame::CLOSE:
                $code = \strlen($frame->payload) >= 2 ? \unpack('n', \substr($frame->payload, 0, 2)) : false;
                // Если закрывал сервер, клиент лишь отвечает эхом: код и причину сервера не затираем
                if ($connection->closedBy === null) {
                    $connection->closedBy    = 'client';
                    $connection->closeCode   = \is_array($code) && \is_int($code[1] ?? null) ? $code[1] : 1005;
                    $connection->closeReason = \mb_substr(\substr($frame->payload, 2), 0, 123);
                }

                $connection->close();

                return;
        }

        $message = $connection->assemble($frame);

        if ($message === null) {
            return;
        }

        if ($message->opcode !== Frame::TEXT) {
            throw new ProtocolException('Only text messages are supported', ProtocolException::UNSUPPORTED_DATA);
        }

        if (!\mb_check_encoding($message->payload, 'UTF-8')) {
            throw new ProtocolException('Text message must be valid UTF-8', ProtocolException::INVALID_PAYLOAD);
        }

        try {
            $this->router->handle($connection, $message->payload);
        } catch (Throwable $exception) {
            report($exception);
            $connection->send(['type' => 'error', 'data' => ['request' => null, 'message' => Translator::get('exceptions.call.server_error')]]);
        }
    }

    private function flush(Connection $connection, Socket $socket): void
    {
        $written = @\socket_write($socket, $connection->outbound());

        if ($written === false) {
            $connection->closedBy ??= 'network';
            $this->disconnect($connection);

            return;
        }

        $connection->consumeOutbound($written);

        if ($connection->closing && !$connection->hasOutbound()) {
            $this->disconnect($connection);
        }
    }

    private function disconnect(Connection $connection): void
    {
        $socket = $this->sockets[$connection->id] ?? null;

        unset($this->sockets[$connection->id]);

        if ($socket !== null) {
            unset($this->connectionsBySocket[\spl_object_id($socket)]);
            \socket_close($socket);
        }

        if ($connection->user !== null) {
            $this->record($connection, 'ws.closed', $connection->closedBy === 'client' ? EventDTO::LEVEL_INFO : EventDTO::LEVEL_WARN, [
                'connection_id' => $connection->id,
                'by'            => $connection->closedBy ?? 'unknown',
                'code'          => $connection->closeCode,
                'reason'        => $connection->closeReason !== '' ? $connection->closeReason : null,
                'duration_s'    => (int)\round(\microtime(true) - $connection->connectedAt),
            ]);
        }

        try {
            $this->router->disconnect($connection);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    private function record(Connection $connection, string $event, string $level, array $context): void
    {
        $this->recordEventTask->run(new EventDTO(
            source: EventDTO::SOURCE_SOCKET,
            event: $event,
            level: $level,
            context: $context,
            userId: $connection->userId(),
            deviceId: $connection->deviceId,
            appVersion: $connection->appVersion,
            ip: $connection->ip,
        ));
    }

    /**
     * @param array<string, mixed> $context
     */
    private function recordServer(string $event, array $context): void
    {
        $this->recordEventTask->run(new EventDTO(source: EventDTO::SOURCE_SOCKET, event: $event, context: $context));
    }

    private static function appVersion(?string $value): ?string
    {
        return $value === null || $value === '' ? null : \mb_substr($value, 0, 32);
    }

    /**
     * Сервер стоит за Caddy: адрес клиента — первый в X-Forwarded-For
     */
    private static function clientIp(HandshakeRequest $request): ?string
    {
        $forwarded = $request->header('x-forwarded-for');
        $first     = $forwarded === null ? '' : \trim(\explode(',', $forwarded)[0]);

        return $first !== '' && \filter_var($first, FILTER_VALIDATE_IP) !== false ? $first : null;
    }

    /**
     * Раз в секунду: пропущенные вызовы, пинг молчащих клиентов, обрыв зависших соединений.
     */
    private function housekeeping(float $now): void
    {
        if ($now - $this->lastHousekeepingAt < self::HOUSEKEEPING_INTERVAL) {
            return;
        }

        $this->lastHousekeepingAt = $now;

        try {
            $this->router->tick(Config::integer('calls.ring_timeout'));
        } catch (Throwable $exception) {
            report($exception);
        }

        $pingInterval = Config::integer('calls.websocket.ping_interval');
        $idleTimeout  = Config::integer('calls.websocket.idle_timeout');

        foreach ($this->registry->all() as $connection) {
            $idle = $now - $connection->lastActivityAt;

            $isDead = ($connection->closing && !$connection->hasOutbound())
                || (!$connection->upgraded && $now - $connection->connectedAt > self::HANDSHAKE_TIMEOUT)
                || $idle > $idleTimeout;

            if ($isDead) {
                if ($idle > $idleTimeout) {
                    // Клиент молчит и на пинги не отвечает: телефон ушёл из сети или уснул
                    $connection->closedBy ??= 'timeout';
                }

                $this->disconnect($connection);
            } elseif ($connection->upgraded && $idle > $pingInterval && $now - $connection->lastPingAt > $pingInterval) {
                $connection->sendFrame(Frame::PING);
                $connection->lastPingAt = $now;
            }
        }
    }

    private function shutdown(): void
    {
        foreach ($this->registry->all() as $connection) {
            $connection->close(self::CLOSE_GOING_AWAY, 'Server shutdown');

            $socket = $this->sockets[$connection->id] ?? null;

            if ($socket !== null && $connection->hasOutbound()) {
                @\socket_write($socket, $connection->outbound());
            }

            $this->disconnect($connection);
        }

        if ($this->listener !== null) {
            \socket_close($this->listener);
            $this->listener = null;
        }
    }
}
