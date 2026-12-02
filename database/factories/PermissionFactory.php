<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Permission>
 */
class PermissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word().'.'.fake()->unique()->word(),
            'label' => fake()->sentence(3),
            'group_name' => fake()->randomElement([
                'Forum',
                'Voting',
                'Kegiatan',
                'Pengumuman',
                'Dokumentasi',
                'Notifikasi',
                'Pengguna',
                'Peran & Hak Akses',
                'Profil',
            ]),
            'description' => fake()->sentence(),
        ];
    }

    /**
     * Put the permission in the given group.
     *
     * @return $this
     */
    public function forGroup(string $groupName): static
    {
        return $this->state(fn (array $attributes) => [
            'group_name' => $groupName,
        ]);
    }
}
