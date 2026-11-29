<?php

declare(strict_types=1);

namespace App\Modules\User\Exceptions;

use App\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

/**
 * @OA\Response(
 *     response="User.RootOnlyException",
 *     description="Только для администратора (users.is_root)",
 *     @OA\JsonContent(
 *         allOf={@OA\Schema(ref="#/components/schemas/ErrorResponse")},
 *         example={"status": "error", "message": "Это доступно только администратору.", "data": null, "errors": {}}
 *     )
 * )
 */
final class RootOnlyException extends ApiException
{
    protected string $errorMessage = 'exceptions.user.root_only';

    protected int $statusCode = Response::HTTP_FORBIDDEN;
}
