<?php

declare(strict_types=1);

namespace App\Modules\User\Database\Factories;

use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
final class UserFactory extends Factory
{
    public const DEFAULT_PASSWORD = 'Password123';

    /**
     * Хэш считается один раз на процесс: bcrypt медленный намеренно,
     * а фабрика в тестах и сидерах вызывается сотни раз.
     */
    private static ?string $passwordHash = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'              => fake()->name(),
            'locale'            => 'ru',
            'email'             => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password'          => self::$passwordHash ??= Hash::make(self::DEFAULT_PASSWORD),
        ];
    }

    /**
     * Ник из латиницы, цифр и _, как требует профиль.
     * Замыкания в state() не static: Laravel привязывает их к фабрике через bindTo().
     */
    public function withUsername(): static
    {
        return $this->state(fn(): array => [
            'username' => Str::of(fake('en_US')->unique()->userName())->lower()->replaceMatches('/[^a-z0-9_]/', '_')->limit(32, '')->toString(),
        ]);
    }

    /**
     * Администратор. В приложении галочку ставят только руками в базе
     */
    public function root(): static
    {
        return $this->state(fn(): array => [
            'is_root' => true,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn(): array => [
            'email_verified_at' => null,
        ]);
    }
}
