<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Requests;

use App\Modules\Auth\DTO\RegisterDTO;
use App\Modules\User\Http\Requests\UpdateProfileRequest;
use App\Services\Translator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * @OA\Schema(
 *     schema="RegisterRequest",
 *     type="object",
 *     required={"name", "username", "email", "password", "password_confirmation", "invite_code"},
 *     @OA\Property(property="name", type="string", maxLength=255, example="Иван Петров"),
 *     @OA\Property(
 *         property="username",
 *         type="string",
 *         pattern="^[a-z0-9_]{3,32}$",
 *         example="ivan_petrov",
 *         description="Ник для поиска: латиница, цифры и _, от 3 до 32 символов. Регистр и ведущий @ не важны"
 *     ),
 *     @OA\Property(property="email", type="string", format="email", maxLength=255, example="new-user@example.com"),
 *     @OA\Property(property="invite_code", type="string", maxLength=64, example="aB3dE5fG7hJ9", description="Код из ссылки-приглашения {сайт}/invite/{code}: регистрация только по приглашению"),
 *     @OA\Property(property="password", type="string", format="password", minLength=8, example="Password123"),
 *     @OA\Property(property="password_confirmation", type="string", format="password", example="Password123"),
 *     @OA\Property(property="device_name", type="string", maxLength=255, nullable=true, example="web")
 * )
 */
final class RegisterRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'invite_code' => ['required', 'string', 'max:64', Rule::exists('invite_links', 'code')],
            'name'        => ['required', 'string', 'max:255'],
            'username'    => ['required', 'string', 'regex:' . UpdateProfileRequest::USERNAME_PATTERN, 'unique:users,username'],
            'email'       => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'password'    => ['required', 'string', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()],
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return Translator::group('fields.register');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['invite_code.exists' => Translator::get('exceptions.invite.not_found')];
    }

    public function toDTO(): RegisterDTO
    {
        return new RegisterDTO(
            name: $this->string('name')->trim()->toString(),
            username: $this->string('username')->toString(),
            email: $this->string('email')->toString(),
            password: $this->string('password')->toString(),
            invite_code: $this->string('invite_code')->trim()->toString(),
        );
    }

    public function deviceName(): string
    {
        return $this->string('device_name', 'web')->toString();
    }

    /**
     * Сначала — только приглашение: без действующего кода остальные поля не проверяем, иначе по ошибке
     * «email занят» посторонний узнал бы, кто зарегистрирован. С кодом — все ошибки полей разом.
     *
     * @throws ValidationException
     */
    protected function prepareForValidation(): void
    {
        Validator::make(
            $this->only('invite_code'),
            ['invite_code' => $this->rules()['invite_code']],
            $this->messages(),
            $this->attributes(),
        )->validate();

        if (\is_string($this->input('email'))) {
            $this->merge(['email' => \mb_strtolower(\trim($this->input('email')))]);
        }

        if (\is_string($this->input('username'))) {
            $this->merge(['username' => \mb_strtolower(\ltrim(\trim($this->input('username')), '@'))]);
        }
    }
}
