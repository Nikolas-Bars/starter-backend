<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Modules\Auth\Tasks\ExtendAccessTokenTask;
use App\Modules\User\Models\User;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Скользящий срок входа: успешный запрос с токеном продлевает его (ExtendAccessTokenTask).
 * После ответа (terminate), чтобы не задерживать клиента.
 */
final class ExtendAccessToken
{
    public function __construct(
        private readonly ExtendAccessTokenTask $extendAccessTokenTask,
    ) {
    }

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if ($response->getStatusCode() >= 400) {
            return;
        }

        $user  = $request->user();
        $token = $user instanceof User ? $user->currentAccessToken() : null;

        if (!$user instanceof User || !$token instanceof PersonalAccessToken || !\is_int($token->getKey())) {
            return;
        }

        try {
            $this->extendAccessTokenTask->run($user, $token);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
