<?php

declare(strict_types=1);

namespace App\Modules\User\Exceptions;

use App\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

/**
 * @OA\Response(
 *     response="User.CannotResetOwnPasswordException",
 *     description="Администратор сбрасывает пароль себе — для этого есть смена пароля в профиле",
 *     @OA\JsonContent(
 *         allOf={@OA\Schema(ref="#/components/schemas/ErrorResponse")},
 *         example={"status": "error", "message": "Свой пароль меняйте в профиле.", "data": null, "errors": {}}
 *     )
 * )
 */
final class CannotResetOwnPasswordException extends ApiException
{
    protected string $errorMessage = 'exceptions.user.cannot_reset_own_password';

    protected int $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
}
