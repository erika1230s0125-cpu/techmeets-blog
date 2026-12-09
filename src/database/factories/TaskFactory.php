<?php

namespace Database\Factories;

use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
     return [
        'title' => fake()->sentence(),
        'description' => fake()->paragraph(),
        'user_id' => User::factory(),
        'is_completed' => false,

    ];
    }
}
