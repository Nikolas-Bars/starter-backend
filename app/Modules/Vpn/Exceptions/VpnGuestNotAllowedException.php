<?php

declare(strict_types=1);

namespace App\Modules\Vpn\Exceptions;

use App\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

/**
 * @OA\Response(
 *     response="Vpn.VpnGuestNotAllowedException",
 *     description="VPN выдают гостю по ссылке для звонка — так нельзя",
 *     @OA\JsonContent(
 *         allOf={@OA\Schema(ref="#/components/schemas/ErrorResponse")},
 *         example={"status": "error", "message": "Гостю по ссылке для звонка VPN выдать нельзя.", "data": null, "errors": {}}
 *     )
 * )
 */
final class VpnGuestNotAllowedException extends ApiException
{
    protected string $errorMessage = 'exceptions.vpn.guest_not_allowed';

    protected int $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
}
