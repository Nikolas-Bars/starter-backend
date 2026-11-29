<?php

declare(strict_types=1);

namespace App\Modules\Auth\Tests\Feature;

use App\Modules\User\Models\User;
use Tests\TestCase;

final class MeControllerTest extends TestCase
{
    public function testReturnsCurrentUser(): void
    {
        $user = $this->actingAsUser();

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonMissingPath('data.password')
            ->assertJsonPath('data.is_root', false);
    }

    public function testShowsRootFlagOnlyToTheRootThemselves(): void
    {
        $root = User::factory()->root()->withUsername()->create();
        $this->actingAsUser($root);

        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.is_root', true);

        $this->actingAsUser();

        $this->getJson('/api/users?search=' . $root->username)
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $root->id)
            ->assertJsonPath('data.items.0.is_root', false);
    }

    public function testTokenStopsWorkingOnceBannedEvenByHandInDatabase(): void
    {
        $user  = User::factory()->create();
        $token = $user->createToken('web')->plainTextToken;

        $this->withToken($token)->getJson('/api/auth/me')->assertOk();

        $user->forceFill(['is_banned' => true])->save();
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function testRejectsInvalidToken(): void
    {
        $this->withToken('1|not-a-real-token')
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function testRejectsRequestWithoutAcceptHeader(): void
    {
        // Без Accept: application/json API всё равно отвечает JSON, а не редиректом на логин
        $this->get('/api/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('status', 'error');
    }
}
