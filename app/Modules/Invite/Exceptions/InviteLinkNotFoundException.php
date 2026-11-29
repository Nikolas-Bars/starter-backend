<?php

declare(strict_types=1);

namespace App\Modules\Invite\Exceptions;

use App\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

/**
 * @OA\Response(
 *     response="Invite.InviteLinkNotFoundException",
 *     description="Ссылки-приглашения нет: код неверный, перевыпущен или её владелец заблокирован",
 *     @OA\JsonContent(
 *         allOf={@OA\Schema(ref="#/components/schemas/ErrorResponse")},
 *         example={"status": "error", "message": "Приглашение недействительно. Попросите новую ссылку.", "data": null, "errors": {}}
 *     )
 * )
 */
final class InviteLinkNotFoundException extends ApiException
{
    protected string $errorMessage = 'exceptions.invite.not_found';

    protected int $statusCode = Response::HTTP_NOT_FOUND;
}
