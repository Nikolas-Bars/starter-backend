<?php

declare(strict_types=1);

namespace App\Modules\Auth\Tests\Feature;

use App\Modules\Invite\Models\InviteLink;
use App\Modules\User\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class RegisterControllerTest extends TestCase
{
    private const URL = '/api/auth/register';

    public function testRegistersUserAndReturnsToken(): void
    {
        $response = $this->postJson(self::URL, [
            'name'                  => 'Иван Петров',
            'username'              => '@Ivan_Petrov',
            'email'                 => 'Ivan@Example.com',
            'password'              => 'Password123',
            'password_confirmation' => 'Password123',
            'invite_code'           => $this->inviteCode(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('message', 'Регистрация прошла успешно.')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'ivan@example.com')
            ->assertJsonPath('data.user.username', 'ivan_petrov')
            ->assertJsonStructure(['data' => ['access_token', 'expires_at', 'user' => ['id', 'name', 'email']]]);

        $user = User::query()->where('email', 'ivan@example.com')->firstOrFail();
        self::assertNotSame('Password123', $user->password);
        self::assertTrue(Hash::check('Password123', $user->password));
        self::assertSame(1, $user->tokens()->count());
        self::assertSame('ru', $user->locale);
    }

    public function testStoresRequestLocale(): void
    {
        $this->withHeader('X-Locale', 'vi')
            ->postJson(self::URL, [
                'name'                  => 'Lan',
                'username'              => 'lan',
                'email'                 => 'lan@example.com',
                'password'              => 'Password123',
                'password_confirmation' => 'Password123',
                'invite_code'           => $this->inviteCode(),
            ])
            ->assertCreated()
            ->assertJsonPath('message', 'Đăng ký thành công.')
            ->assertJsonPath('data.user.locale', 'vi');
    }

    public function testIssuedTokenAuthorizesRequests(): void
    {
        $token = $this->postJson(self::URL, [
            'name'                  => 'Иван Петров',
            'username'              => 'ivan2',
            'email'                 => 'ivan@example.com',
            'password'              => 'Password123',
            'password_confirmation' => 'Password123',
            'invite_code'           => $this->inviteCode(),
        ])->json('data.access_token');

        $this->withToken((string)$token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'ivan@example.com');
    }

    public function testRejectsTakenEmail(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson(self::URL, [
            'name'                  => 'Дубль',
            'username'              => 'dubl',
            'email'                 => 'TAKEN@example.com',
            'password'              => 'Password123',
            'password_confirmation' => 'Password123',
            'invite_code'           => $this->inviteCode(),
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Такое значение поля «email» уже занято.');
    }

    public function testRejectsWeakPassword(): void
    {
        $this->postJson(self::URL, [
            'name'                  => 'Иван',
            'username'              => 'weak',
            'email'                 => 'weak@example.com',
            'password'              => 'password',
            'password_confirmation' => 'password',
            'invite_code'           => $this->inviteCode(),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function testRejectsPasswordConfirmationMismatch(): void
    {
        $this->postJson(self::URL, [
            'name'                  => 'Иван',
            'username'              => 'mismatch',
            'email'                 => 'mismatch@example.com',
            'password'              => 'Password123',
            'password_confirmation' => 'Password124',
            'invite_code'           => $this->inviteCode(),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function testRequiresAllFields(): void
    {
        // Без приглашения — только его ошибка, остальное не проверяется
        $this->postJson(self::URL, [])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Проверьте правильность заполнения полей.')
            ->assertJsonValidationErrors(['invite_code'])
            ->assertJsonMissingValidationErrors(['name', 'email']);

        $this->postJson(self::URL, ['invite_code' => $this->inviteCode()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'username', 'email', 'password']);
    }

    public function testRejectsInvalidUsername(): void
    {
        foreach (['iv', 'иван', 'ivan petrov', \str_repeat('a', 33)] as $username) {
            $this->postJson(self::URL, [
                'name'                  => 'Иван',
                'username'              => $username,
                'email'                 => 'nick@example.com',
                'password'              => 'Password123',
                'password_confirmation' => 'Password123',
                'invite_code'           => $this->inviteCode(),
            ])
                ->assertUnprocessable()
                ->assertJsonPath('errors.username.0', 'Ник: латинские буквы, цифры и _, от 3 до 32 символов.');
        }
    }

    public function testRejectsTakenUsername(): void
    {
        User::factory()->create(['username' => 'ivan']);

        $this->postJson(self::URL, [
            'name'                  => 'Иван',
            'username'              => 'IVAN',
            'email'                 => 'other@example.com',
            'password'              => 'Password123',
            'password_confirmation' => 'Password123',
            'invite_code'           => $this->inviteCode(),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['username']);
    }

    public function testRequiresValidInviteAndRemembersInviter(): void
    {
        $payload = [
            'name'                  => 'Мама',
            'username'              => 'mama',
            'email'                 => 'mama@example.com',
            'password'              => 'Password123',
            'password_confirmation' => 'Password123',
        ];

        $this->postJson(self::URL, $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('invite_code');

        $this->postJson(self::URL, [...$payload, 'invite_code' => 'nope'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.invite_code.0', 'Приглашение недействительно. Попросите новую ссылку.');

        $link = InviteLink::factory()->create();

        $this->postJson(self::URL, [...$payload, 'invite_code' => $link->code])->assertCreated();

        $user = User::query()->where('email', 'mama@example.com')->firstOrFail();
        self::assertSame($link->user_id, $user->invited_by_id);
    }

    public function testWithoutValidInviteDoesNotRevealTakenEmailOrNickname(): void
    {
        User::factory()->create(['email' => 'taken@example.com', 'username' => 'taken']);

        $this->postJson(self::URL, [
            'name'                  => 'Чужой',
            'username'              => 'taken',
            'email'                 => 'taken@example.com',
            'password'              => 'Password123',
            'password_confirmation' => 'Password123',
            'invite_code'           => 'guess',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('invite_code')
            ->assertJsonMissingValidationErrors(['email', 'username']);
    }

    public function testInviteOfBannedUserDoesNotWork(): void
    {
        $link = InviteLink::factory()->create();
        $link->owner->forceFill(['is_banned' => true])->save();

        $this->postJson(self::URL, [
            'name'                  => 'Чужой',
            'username'              => 'stranger',
            'email'                 => 'stranger@example.com',
            'password'              => 'Password123',
            'password_confirmation' => 'Password123',
            'invite_code'           => $link->code,
        ])->assertUnprocessable()->assertJsonValidationErrors('invite_code');

        self::assertFalse(User::query()->where('email', 'stranger@example.com')->exists());
    }

    /**
     * Регистрация только по приглашению: действующий код чужой ссылки
     */
    private function inviteCode(): string
    {
        return InviteLink::factory()->create()->code;
    }
}
