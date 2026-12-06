<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Modules\EventLog\DTO\EventDTO;
use App\Modules\EventLog\Tasks\DescribeAuthFailureTask;
use App\Modules\EventLog\Tasks\RecordEventTask;
use App\Modules\User\Models\User;
use App\Services\ClientInfo;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Каждый запрос к API — строка «http» в журнале событий: кто, откуда, что, код ответа и время.
 * Пишется после отправки ответа (terminate), так что клиент её не ждёт. На 401 — ещё и причина
 * (DescribeAuthFailureTask): по ней видно, почему человека выкинуло из аккаунта.
 */
final class LogApiRequest
{
    private const STARTED_AT = 'event_log.started_at';

    private const STARTED_AT_TIME = 'event_log.started_at_time';

    /**
     * Сами события клиентов в журнал запросов не пишем, если всё прошло хорошо: это шум
     */
    private const QUIET_PATHS = ['api/client-events'];

    /**
     * 401 здесь — неверный пароль, а не отвергнутый токен: причину входа не ищем
     */
    private const CREDENTIAL_PATHS = ['api/auth/login', 'api/auth/register'];

    /**
     * Параметры маршрута, которые сами по себе дают доступ (код приглашения, ссылки для звонка):
     * в журнал пишем путь без них
     */
    private const SECRET_ROUTE_PARAMETERS = ['code'];

    public function __construct(
        private readonly RecordEventTask         $recordEventTask,
        private readonly DescribeAuthFailureTask $describeAuthFailureTask,
    ) {
    }

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set(self::STARTED_AT, \hrtime(true));
        $request->attributes->set(self::STARTED_AT_TIME, Date::now());

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            $this->record($request, $response);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function record(Request $request, Response $response): void
    {
        $status    = $response->getStatusCode();
        $startedAt = $request->attributes->get(self::STARTED_AT);
        $ms        = \is_int($startedAt) ? (int)\round((\hrtime(true) - $startedAt) / 1_000_000) : null;
        $slow      = $ms !== null && $ms >= Config::integer('event_log.slow_request_ms');
        $path      = $request->path();

        if ($status < 400 && !$slow && (!Config::boolean('event_log.log_all_requests') || \in_array($path, self::QUIET_PATHS, true))) {
            return;
        }

        // 429 — лимит уже сработал: запись на каждый такой ответ сама стала бы потоком в базу
        if ($status === 429) {
            return;
        }

        $client  = ClientInfo::fromRequest($request);
        $user    = $request->user();
        $token   = $user instanceof User ? $user->currentAccessToken() : null;
        $context = [
            'method' => $request->method(),
            'path'   => self::maskedPath($request),
            'status' => $status,
            'ms'     => $ms,
        ];

        if ($client->platform !== null) {
            $context['platform'] = $client->platform;
        }

        $userId   = $user instanceof User ? $user->id : null;
        $tokenKey = $token instanceof PersonalAccessToken ? $token->getKey() : null;
        $tokenId  = \is_int($tokenKey) ? $tokenKey : null;

        if ($status >= 400) {
            $context['error'] = self::errorMessage($response);
        }

        $exception = $response instanceof JsonResponse || $response instanceof \Illuminate\Http\Response ? $response->exception : null;

        // Только класс и код: в тексте ошибки базы Laravel держит весь SQL со значениями (тексты,
        // email). Подробности — в логе Laravel (report)
        if ($status >= 500 && $exception instanceof Throwable) {
            $context['exception'] = $exception::class . ($exception->getCode() !== 0 ? ' #' . (string)$exception->getCode() : '');
        }

        if ($status === 401 && !\in_array($path, self::CREDENTIAL_PATHS, true)) {
            $failure         = $this->describeAuthFailureTask->run($request->bearerToken());
            $context['auth'] = ['reason' => $failure['reason'], ...$failure['details']];
            $userId ??= $failure['user_id'];
            $tokenId ??= $failure['token_id'];
        }

        $this->recordEventTask->run(new EventDTO(
            source: EventDTO::SOURCE_SERVER,
            event: 'http',
            level: match (true) {
                $status >= 500        => EventDTO::LEVEL_ERROR,
                $status >= 400, $slow => EventDTO::LEVEL_WARN,
                default               => EventDTO::LEVEL_INFO,
            },
            context: $context,
            userId: $userId,
            deviceId: $client->deviceId,
            tokenId: $tokenId,
            appVersion: $client->appVersion,
            ip: $request->ip(),
            // Время начала запроса: медленный запрос встаёт в ленте туда, где он начался
            occurredAt: $request->attributes->get(self::STARTED_AT_TIME) instanceof Carbon ? $request->attributes->get(self::STARTED_AT_TIME) : Date::now(),
        ));
    }

    private static function maskedPath(Request $request): string
    {
        $path  = '/' . $request->path();
        $route = $request->route();

        if (!$route instanceof Route) {
            return $path;
        }

        foreach (self::SECRET_ROUTE_PARAMETERS as $name) {
            $value = $route->parameter($name);

            if (\is_string($value) && $value !== '') {
                $path = \str_replace('/' . \rawurlencode($value), '/{' . $name . '}', $path);
                $path = \str_replace('/' . $value, '/{' . $name . '}', $path);
            }
        }

        return $path;
    }

    /**
     * Текст ошибки из ответа {status, message, data, errors}
     */
    private static function errorMessage(Response $response): ?string
    {
        if (!$response instanceof JsonResponse) {
            return null;
        }

        $data    = $response->getData(true);
        $message = \is_array($data) ? ($data['message'] ?? null) : null;

        return \is_string($message) ? \mb_substr($message, 0, 300) : null;
    }
}
