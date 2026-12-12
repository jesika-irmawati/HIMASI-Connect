<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_the_five_demo_accounts_once(): void
    {
        $emails = [
            'superuser@himasi.com',
            'ria.gabrieliu@himasi.com',
            'sebaro134@gmail.com',
            'gumilangmegasari@gmail.com',
            'julian.berlin@himasi.com',
        ];

        $this->seed();

        $this->assertSame(5, User::query()->count());

        foreach ($emails as $email) {
            $this->assertDatabaseHas('users', ['email' => $email]);
        }

        $this->assertDatabaseMissing('users', ['email' => 'superuser@himasi.test']);
        $this->assertDatabaseMissing('users', ['email' => 'ketua@himasi.test']);

        $this->assertSame('Super User', User::where('email', 'superuser@himasi.com')->firstOrFail()->role->name);
        $this->assertSame('Pengurus', User::where('email', 'ria.gabrieliu@himasi.com')->firstOrFail()->role->name);
        $this->assertSame('Ketua HIMASI', User::where('email', 'ria.gabrieliu@himasi.com')->firstOrFail()->position);
        $this->assertSame('Pengurus', User::where('email', 'sebaro134@gmail.com')->firstOrFail()->role->name);
        $this->assertSame('Divisi Minat Bakat dan Komunikasi', User::where('email', 'sebaro134@gmail.com')->firstOrFail()->position);
        $this->assertSame('Pembina', User::where('email', 'gumilangmegasari@gmail.com')->firstOrFail()->role->name);
        $this->assertSame('Anggota', User::where('email', 'julian.berlin@himasi.com')->firstOrFail()->role->name);
        $this->assertSame('2021000003', User::where('email', 'julian.berlin@himasi.com')->firstOrFail()->nim);

        $this->assertDatabaseHas('discussions', ['title' => 'Demo HIMASI: Usulan Program Kerja']);
        $this->assertDatabaseHas('votings', ['title' => 'Demo HIMASI: Persetujuan Program Kerja']);
        $this->assertDatabaseHas('activities', ['title' => 'Demo HIMASI: Workshop Laravel Dasar']);
    }

    public function test_running_the_database_seeder_again_keeps_accounts_and_passwords(): void
    {
        $this->seed();

        $passwords = User::query()->orderBy('id')->pluck('password', 'email')->all();
        $verifiedAt = User::query()->orderBy('id')->get()
            ->mapWithKeys(fn (User $user): array => [$user->email => $user->email_verified_at?->toDateTimeString()])
            ->all();

        $this->seed();

        $this->assertSame(5, User::query()->count());
        $this->assertSame($passwords, User::query()->orderBy('id')->pluck('password', 'email')->all());
        $this->assertSame(
            $verifiedAt,
            User::query()->orderBy('id')->get()
                ->mapWithKeys(fn (User $user): array => [$user->email => $user->email_verified_at?->toDateTimeString()])
                ->all()
        );
    }
}
