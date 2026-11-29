<?php

declare(strict_types=1);

namespace App\Modules\Invite\Exceptions;

use App\Exceptions\ApiException;
use App\Services\Translator;
use Symfony\Component\HttpFoundation\Response;

/**
 * @OA\Response(
 *     response="Invite.InvalidInviteCodeException",
 *     description="Регистрация с неверным приглашением: ошибка поля invite_code, как при валидации",
 *     @OA\JsonContent(
 *         allOf={@OA\Schema(ref="#/components/schemas/ErrorResponse")},
 *         example={"status": "error", "message": "Приглашение недействительно. Попросите новую ссылку.", "data": null, "errors": {"invite_code": {"Приглашение недействительно. Попросите новую ссылку."}}}
 *     )
 * )
 */
final class InvalidInviteCodeException extends ApiException
{
    protected string $errorMessage = 'exceptions.invite.not_found';

    protected int $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;

    public function __construct()
    {
        parent::__construct();

        $this->errors = ['invite_code' => [Translator::get($this->errorMessage)]];
    }
}
