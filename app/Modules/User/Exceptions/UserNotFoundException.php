<?php

declare(strict_types=1);

namespace App\Modules\User\Exceptions;

use App\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

/**
 * @OA\Response(
 *     response="User.UserNotFoundException",
 *     description="Пользователя нет",
 *     @OA\JsonContent(
 *         allOf={@OA\Schema(ref="#/components/schemas/ErrorResponse")},
 *         example={"status": "error", "message": "Пользователь не найден.", "data": null, "errors": {}}
 *     )
 * )
 */
final class UserNotFoundException extends ApiException
{
    protected string $errorMessage = 'exceptions.user.not_found';

    protected int $statusCode = Response::HTTP_NOT_FOUND;
}
