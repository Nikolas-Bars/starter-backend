<?php

declare(strict_types=1);

namespace App\Modules\User\Exceptions;

use App\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

/**
 * @OA\Response(
 *     response="User.CannotResetRootPasswordException",
 *     description="Пароль администратора (в том числе свой) не сбрасывают: иначе один администратор мог бы войти как другой. Свой пароль меняют в профиле",
 *     @OA\JsonContent(
 *         allOf={@OA\Schema(ref="#/components/schemas/ErrorResponse")},
 *         example={"status": "error", "message": "Пароль администратора сбросить нельзя: его меняют в профиле.", "data": null, "errors": {}}
 *     )
 * )
 */
final class CannotResetRootPasswordException extends ApiException
{
    protected string $errorMessage = 'exceptions.user.cannot_reset_root_password';

    protected int $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
}
