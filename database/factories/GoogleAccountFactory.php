<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\GoogleAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoogleAccount>
 */
final class GoogleAccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'refresh_token' => $this->faker->sha256(),
            'calendar_id' => null,
        ];
    }
}
