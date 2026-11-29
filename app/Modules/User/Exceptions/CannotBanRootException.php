<?php

declare(strict_types=1);

namespace App\Modules\User\Exceptions;

use App\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

/**
 * @OA\Response(
 *     response="User.CannotBanRootException",
 *     description="Администратора (в том числе себя) заблокировать нельзя — иначе можно запереть всех",
 *     @OA\JsonContent(
 *         allOf={@OA\Schema(ref="#/components/schemas/ErrorResponse")},
 *         example={"status": "error", "message": "Администратора заблокировать нельзя.", "data": null, "errors": {}}
 *     )
 * )
 */
final class CannotBanRootException extends ApiException
{
    protected string $errorMessage = 'exceptions.user.cannot_ban_root';

    protected int $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
}
