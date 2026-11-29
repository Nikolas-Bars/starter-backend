<?php

declare(strict_types=1);

namespace App\Modules\User\Exceptions;

use App\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

/**
 * @OA\Response(
 *     response="User.UserBannedException",
 *     description="Аккаунт заблокирован администратором: войти нельзя (пароль при этом верный)",
 *     @OA\JsonContent(
 *         allOf={@OA\Schema(ref="#/components/schemas/ErrorResponse")},
 *         example={"status": "error", "message": "Аккаунт заблокирован.", "data": null, "errors": {}}
 *     )
 * )
 */
final class UserBannedException extends ApiException
{
    protected string $errorMessage = 'exceptions.user.banned';

    protected int $statusCode = Response::HTTP_FORBIDDEN;
}
