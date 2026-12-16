<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserContactDetail;
use App\UserContactDetailKind;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserContactDetail>
 */
class UserContactDetailFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'kind' => UserContactDetailKind::Phone,
            'value' => '+2557'.fake()->numerify('########'),
        ];
    }

    public function email(): static
    {
        return $this->state(fn (): array => [
            'kind' => UserContactDetailKind::Email,
            'value' => fake()->unique()->safeEmail(),
        ]);
    }
}
