<?php

declare(strict_types=1);

namespace App\Modules\Invite\Database\Factories;

use App\Modules\Invite\Models\InviteLink;
use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<InviteLink>
 */
final class InviteLinkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'code'    => Str::random(12),
        ];
    }
}
