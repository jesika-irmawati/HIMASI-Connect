<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Document>
 */
class DocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fileName = fake()->unique()->slug().'.pdf';

        return [
            'user_id' => User::factory(),
            'activity_id' => null,
            'title' => fake()->sentence(4),
            'type' => 'Umum',
            'description' => fake()->sentence(),
            'file_path' => 'documents/private/'.$fileName,
            'file_name' => $fileName,
            'file_mime' => 'application/pdf',
            'file_size' => fake()->numberBetween(1024, 5_000_000),
        ];
    }

    /**
     * Attach the document to the given activity.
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
     * Set the document type.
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
