<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Announcement>
 */
class AnnouncementFactory extends Factory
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
            'activity_id' => null,
            'title' => fake()->sentence(5),
            'content' => fake()->paragraph(),
            'category' => 'Umum',
            'image' => null,
            'is_important' => false,
            'status' => 'draft',
            'published_at' => null,
        ];
    }

    /**
     * Attach the announcement to the given activity.
     *
     * @return $this
     */
    public function forActivity(Activity $activity): static
    {
        return $this->state(fn (array $attributes) => [
            'activity_id' => $activity->id,
        ]);
    }

    /**
     * Indicate that the announcement is published.
     *
     * @return $this
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
    }

    /**
     * Indicate that the announcement is scheduled for the future.
     *
     * @return $this
     */
    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'published',
            'published_at' => now()->addDay(),
        ]);
    }

    /**
     * Indicate that the announcement is archived.
     *
     * @return $this
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'archived',
            'published_at' => now()->subWeek(),
        ]);
    }

    /**
     * Indicate that the announcement is important.
     *
     * @return $this
     */
    public function important(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_important' => true,
        ]);
    }
}
