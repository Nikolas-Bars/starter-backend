<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Requests;

use App\Services\Translator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * @OA\Schema(
 *     schema="ChangePasswordRequest",
 *     type="object",
 *     required={"current_password", "password", "password_confirmation"},
 *     @OA\Property(property="current_password", type="string", example="Kx7m-Pq4t-9vWz", description="Текущий пароль (в том числе временный от администратора)"),
 *     @OA\Property(property="password", type="string", minLength=8, example="NewSecret123", description="Не короче 8, буквы в обоих регистрах и цифры"),
 *     @OA\Property(property="password_confirmation", type="string", example="NewSecret123")
 * )
 */
final class ChangePasswordRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'string', 'confirmed', 'different:current_password', Password::min(8)->letters()->mixedCase()->numbers()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return Translator::group('fields.password_change');
    }
}
