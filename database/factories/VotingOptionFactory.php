<?php

namespace Database\Factories;

use App\Models\Voting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\VotingOption>
 */
class VotingOptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'voting_id' => Voting::factory(),
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->sentence(),
        ];
    }

    /**
     * Attach the option to the given voting.
     *
     * @return $this
     */
    public function forVoting(Voting $voting): static
    {
        return $this->state(fn (array $attributes) => [
            'voting_id' => $voting->id,
        ]);
    }
}
