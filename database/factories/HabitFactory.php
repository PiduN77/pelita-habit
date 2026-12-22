<?php

namespace Database\Factories;

use App\Models\Habit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Habit>
 */
class HabitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->words(2, true),
            'icon' => 'circle-check',
            'frequency_type' => 'daily',
            'target_per_week' => null,
            'start_date' => '2026-01-01',
            'sort_order' => 0,
        ];
    }

    public function weekly(int $target = 3): static
    {
        return $this->state(fn () => [
            'frequency_type' => 'weekly',
            'target_per_week' => $target,
        ]);
    }

    /**
     * @param  list<string>  $dates
     */
    public function loggedOn(array $dates): static
    {
        return $this->afterCreating(fn (Habit $habit) => $habit->logs()->createMany(
            array_map(fn (string $date) => ['log_date' => $date], $dates),
        ));
    }
}
