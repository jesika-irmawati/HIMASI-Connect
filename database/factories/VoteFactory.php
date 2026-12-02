<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Voting;
use App\Models\VotingOption;
use Closure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Vote>
 */
class VoteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'voting_id' => function (array $attributes) {
                if (
                    isset($attributes['voting_option_id'])
                    && ! ($attributes['voting_option_id'] instanceof Closure)
                ) {
                    return VotingOption::query()
                        ->findOrFail($attributes['voting_option_id'])
                        ->voting_id;
                }

                return Voting::factory();
            },
            'voting_option_id' => function (array $attributes) {
                return VotingOption::factory()
                    ->create(['voting_id' => $attributes['voting_id']])
                    ->id;
            },
            'user_id' => User::factory(),
        ];
    }

    /**
     * Cast the vote for the given option.
     *
     * @return $this
     */
    public function forOption(VotingOption $option): static
    {
        return $this->state(fn (array $attributes) => [
            'voting_id' => $option->voting_id,
            'voting_option_id' => $option->id,
        ]);
    }
}
