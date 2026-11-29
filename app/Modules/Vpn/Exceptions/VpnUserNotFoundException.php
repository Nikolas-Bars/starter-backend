<?php

declare(strict_types=1);

namespace App\Modules\Vpn\Exceptions;

use App\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

/**
 * @OA\Response(
 *     response="Vpn.VpnUserNotFoundException",
 *     description="Пользователя, которому выдают или у которого забирают VPN, нет",
 *     @OA\JsonContent(
 *         allOf={@OA\Schema(ref="#/components/schemas/ErrorResponse")},
 *         example={"status": "error", "message": "Пользователь «42» не найден.", "data": null, "errors": {}}
 *     )
 * )
 */
final class VpnUserNotFoundException extends ApiException
{
    protected string $errorMessage = 'exceptions.vpn.user_not_found';

    protected int $statusCode = Response::HTTP_NOT_FOUND;

    /**
     * @param string $user id или email, как его искали
     */
    public function __construct(string $user)
    {
        parent::__construct();

        $this->messageReplace = ['user' => $user];
    }
}
