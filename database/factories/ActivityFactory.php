<?php

namespace Database\Factories;

use App\Models\Voting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Activity>
 */
class ActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'voting_id' => null,
            'title' => fake()->sentence(5),
            'type' => 'Rapat',
            'description' => fake()->paragraph(),
            'starts_at' => now()->addWeek(),
            'location' => 'Aula Kampus',
            'status' => 'upcoming',
            'image' => null,
        ];
    }

    /**
     * Attach the activity to the given voting.
     *
     * @return $this
     */
    public function forVoting(Voting $voting): static
    {
        return $this->state(fn (array $attributes) => [
            'voting_id' => $voting->id,
        ]);
    }

    /**
     * Indicate that the activity is ongoing.
     *
     * @return $this
     */
    public function ongoing(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_at' => now()->subHour(),
            'status' => 'ongoing',
        ]);
    }

    /**
     * Indicate that the activity is completed.
     *
     * @return $this
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_at' => now()->subWeek(),
            'status' => 'completed',
        ]);
    }

    /**
     * Indicate that the activity is cancelled.
     *
     * @return $this
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }
}
