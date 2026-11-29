<?php

declare(strict_types=1);

namespace App\Modules\User\Exceptions;

use App\Exceptions\ApiException;
use App\Services\Translator;
use Symfony\Component\HttpFoundation\Response;

/**
 * @OA\Response(
 *     response="User.WrongCurrentPasswordException",
 *     description="Неверный текущий пароль: ошибка поля current_password, как при валидации",
 *     @OA\JsonContent(
 *         allOf={@OA\Schema(ref="#/components/schemas/ErrorResponse")},
 *         example={"status": "error", "message": "Неверный текущий пароль.", "data": null, "errors": {"current_password": {"Неверный текущий пароль."}}}
 *     )
 * )
 */
final class WrongCurrentPasswordException extends ApiException
{
    protected string $errorMessage = 'exceptions.user.wrong_current_password';

    protected int $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;

    public function __construct()
    {
        parent::__construct();

        $this->errors = ['current_password' => [Translator::get($this->errorMessage)]];
    }
}
