<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Notification>
 */
class NotificationFactory extends Factory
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
            'announcement_id' => null,
            'type' => 'system',
            'title' => fake()->sentence(4),
            'content' => fake()->paragraph(),
            'read_at' => null,
        ];
    }

    /**
     * Attach the notification to the given announcement.
     *
     * @return $this
     */
    public function forAnnouncement(Announcement $announcement): static
    {
        return $this->state(fn (array $attributes) => [
            'announcement_id' => $announcement->id,
        ]);
    }

    /**
     * Indicate that the notification has been read.
     *
     * @return $this
     */
    public function read(): static
    {
        return $this->state(fn (array $attributes) => [
            'read_at' => now()->subHour(),
        ]);
    }

    /**
     * Indicate that the notification is unread.
     *
     * @return $this
     */
    public function unread(): static
    {
        return $this->state(fn (array $attributes) => [
            'read_at' => null,
        ]);
    }

    /**
     * Set the notification type.
     *
     * @return $this
     */
    public function type(string $type): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => $type,
        ]);
    }
}
