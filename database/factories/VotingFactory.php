<?php

namespace Database\Factories;

use App\Models\Discussion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Voting>
 */
class VotingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'discussion_id' => null,
            'title' => fake()->sentence(5),
            'question' => fake()->sentence().'?',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addWeek(),
            'status' => 'active',
        ];
    }

    /**
     * Set the user who created the voting.
     *
     * @return $this
     */
    public function forCreator(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
        ]);
    }

    /**
     * Attach the voting to the given discussion.
     *
     * @return $this
     */
    public function forDiscussion(Discussion $discussion): static
    {
        return $this->state(fn (array $attributes) => [
            'discussion_id' => $discussion->id,
        ]);
    }

    /**
     * Indicate that the voting has not started yet.
     *
     * @return $this
     */
    public function upcoming(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addWeek(),
            'status' => 'active',
        ]);
    }

    /**
     * Indicate that the voting is closed.
     *
     * @return $this
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subDay(),
            'status' => 'closed',
        ]);
    }
}
