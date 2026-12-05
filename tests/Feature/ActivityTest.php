<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use App\Models\Voting;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class ActivityTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-05 10:00:00');
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_activity_routes_are_registered_at_expected_paths(): void
    {
        $activity = $this->createActivity();

        $this->assertTrue(Route::has('activities.index'));
        $this->assertTrue(Route::has('activities.create'));
        $this->assertTrue(Route::has('activities.store'));
        $this->assertTrue(Route::has('activities.show'));
        $this->assertTrue(Route::has('activities.edit'));
        $this->assertTrue(Route::has('activities.update'));
        $this->assertTrue(Route::has('activities.destroy'));

        $this->assertSame(url('/activities'), route('activities.index'));
        $this->assertSame(url('/activities/create'), route('activities.create'));
        $this->assertSame(url('/activities/'.$activity->id), route('activities.show', $activity));
        $this->assertSame(url('/activities/'.$activity->id.'/edit'), route('activities.edit', $activity));
        $this->assertSame(url('/activities/'.$activity->id), route('activities.update', $activity));
        $this->assertSame(url('/activities/'.$activity->id), route('activities.destroy', $activity));
    }

    public function test_guest_cannot_access_any_activity_management_route(): void
    {
        $activity = $this->createActivity();

        $this->get(route('activities.index'))->assertRedirect(route('auth.login'));
        $this->get(route('activities.create'))->assertRedirect(route('auth.login'));
        $this->get(route('activities.show', $activity))->assertRedirect(route('auth.login'));
        $this->get(route('activities.edit', $activity))->assertRedirect(route('auth.login'));

        $this->post(route('activities.store'), $this->validPayload())
            ->assertRedirect(route('auth.login'));
        $this->put(route('activities.update', $activity), $this->validPayload())
            ->assertRedirect(route('auth.login'));
        $this->delete(route('activities.destroy', $activity))
            ->assertRedirect(route('auth.login'));

        $this->assertDatabaseCount('activities', 1);
        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'title' => $activity->title,
        ]);
    }

    public function test_inactive_user_is_logged_out_from_activity_pages(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get(route('activities.index'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.inactive'));

        $this->assertGuest();
    }

    public function test_user_without_activity_view_permission_cannot_open_the_index_or_detail(): void
    {
        $user = $this->createUserWithPermissions(
            ['activity.create'],
            [],
            'Pengelola Tanpa Lihat'
        );
        $activity = $this->createActivity();

        $this->actingAs($user)
            ->get(route('activities.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('activities.show', $activity))
            ->assertForbidden();
    }

    public function test_viewer_can_read_activities_but_cannot_manage_them(): void
    {
        $viewer = $this->createViewer();
        $activity = $this->createActivity();

        $this->actingAs($viewer)
            ->get(route('activities.index'))
            ->assertOk()
            ->assertSee($activity->title);

        $this->actingAs($viewer)
            ->get(route('activities.show', $activity))
            ->assertOk()
            ->assertSee($activity->title);

        $this->actingAs($viewer)
            ->get(route('activities.create'))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post(route('activities.store'), $this->validPayload())
            ->assertForbidden();

        $this->actingAs($viewer)
            ->get(route('activities.edit', $activity))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->put(route('activities.update', $activity), $this->validPayload(['title' => 'Judul Tidak Sah']))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->delete(route('activities.destroy', $activity))
            ->assertForbidden();

        $this->assertDatabaseCount('activities', 1);
        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'title' => $activity->title,
        ]);
    }

    public function test_super_user_with_activity_permissions_can_manage_activities(): void
    {
        $superUser = $this->createUserWithPermissions(
            ['activity.view', 'activity.create', 'activity.update', 'activity.delete'],
            ['position' => 'Ketua'],
            'Super User'
        );

        $this->actingAs($superUser)
            ->get(route('activities.create'))
            ->assertOk()
            ->assertSee('Buat Kegiatan Baru');

        $this->actingAs($superUser)
            ->post(route('activities.store'), $this->validPayload())
            ->assertRedirect();

        $this->assertDatabaseHas('activities', [
            'title' => 'Seminar Teknologi',
            'status' => 'upcoming',
        ]);
    }

    public function test_activity_index_can_search_title_description_and_location(): void
    {
        $viewer = $this->createViewer();

        $this->createActivity([
            'title' => 'Workshop Laravel Dasar',
            'description' => 'Pelatihan controller dan model Laravel.',
            'location' => 'Aula Kampus',
            'starts_at' => now()->subDay(),
            'status' => 'completed',
        ]);
        $this->createActivity([
            'title' => 'Rapat Evaluasi Program',
            'description' => 'Evaluasi pelaksanaan program kerja.',
            'location' => 'Ruang Rapat',
            'starts_at' => now()->subDays(2),
            'status' => 'completed',
        ]);
        $this->createActivity([
            'title' => 'Bakti Sosial Anggota',
            'description' => 'Kegiatan sosial bersama warga.',
            'location' => 'Lapangan Kampus',
            'starts_at' => now()->subDays(3),
            'status' => 'completed',
        ]);

        $this->actingAs($viewer)
            ->get(route('activities.index', ['search' => 'Laravel']))
            ->assertOk()
            ->assertSee('Workshop Laravel Dasar')
            ->assertDontSee('Rapat Evaluasi Program')
            ->assertDontSee('Bakti Sosial Anggota');

        $this->actingAs($viewer)
            ->get(route('activities.index', ['search' => 'Evaluasi']))
            ->assertOk()
            ->assertSee('Rapat Evaluasi Program')
            ->assertDontSee('Workshop Laravel Dasar')
            ->assertDontSee('Bakti Sosial Anggota');

        $this->actingAs($viewer)
            ->get(route('activities.index', ['search' => 'Lapangan']))
            ->assertOk()
            ->assertSee('Bakti Sosial Anggota')
            ->assertDontSee('Workshop Laravel Dasar')
            ->assertDontSee('Rapat Evaluasi Program');
    }

    public function test_activity_index_filters_by_status_and_ignores_invalid_status(): void
    {
        $viewer = $this->createViewer();

        $this->createActivity([
            'title' => 'Kegiatan Akan Datang Uji',
            'starts_at' => now()->subDay(),
            'status' => 'upcoming',
        ]);
        $this->createActivity([
            'title' => 'Kegiatan Berlangsung Uji',
            'starts_at' => now()->subHour(),
            'status' => 'ongoing',
        ]);
        $this->createActivity([
            'title' => 'Kegiatan Selesai Uji',
            'starts_at' => now()->subDays(2),
            'status' => 'completed',
        ]);

        $this->actingAs($viewer)
            ->get(route('activities.index', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('Kegiatan Selesai Uji')
            ->assertDontSee('Kegiatan Berlangsung Uji')
            ->assertDontSee('Kegiatan Akan Datang Uji');

        $this->actingAs($viewer)
            ->get(route('activities.index', ['status' => 'upcoming']))
            ->assertOk()
            ->assertSee('Kegiatan Akan Datang Uji')
            ->assertDontSee('Kegiatan Berlangsung Uji')
            ->assertDontSee('Kegiatan Selesai Uji');

        $this->actingAs($viewer)
            ->get(route('activities.index', ['status' => 'invalid']))
            ->assertOk()
            ->assertViewHas('status', null)
            ->assertSee('Kegiatan Akan Datang Uji')
            ->assertSee('Kegiatan Berlangsung Uji')
            ->assertSee('Kegiatan Selesai Uji');
    }

    public function test_activity_index_is_paginated(): void
    {
        $viewer = $this->createViewer();

        foreach (range(1, 10) as $number) {
            $this->createActivity([
                'title' => 'Kegiatan Uji '.$number,
                'starts_at' => now()->subDays(2),
                'status' => 'completed',
            ]);
        }

        $this->actingAs($viewer)
            ->get(route('activities.index'))
            ->assertOk()
            ->assertViewHas('activities', function ($activities): bool {
                return $activities->count() === 9 && $activities->total() === 10;
            });

        $this->actingAs($viewer)
            ->get(route('activities.index', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('activities', function ($activities): bool {
                return $activities->count() === 1 && $activities->total() === 10;
            });
    }

    public function test_create_form_shows_activity_fields_and_available_votings(): void
    {
        $manager = $this->createManager();
        $voting = Voting::factory()->create(['title' => 'Voting Kegiatan Uji']);

        $this->actingAs($manager)
            ->get(route('activities.create'))
            ->assertOk()
            ->assertSee('Buat Kegiatan Baru')
            ->assertSee('name="title"', false)
            ->assertSee('name="starts_at"', false)
            ->assertSee('name="status"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee($voting->title);
    }

    public function test_manager_can_create_an_activity_with_a_related_voting(): void
    {
        $manager = $this->createManager();
        $voting = Voting::factory()->create();

        $this->actingAs($manager)
            ->post(route('activities.store'), $this->validPayload([
                'voting_id' => $voting->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('status', 'Kegiatan berhasil dibuat.');

        $activity = Activity::query()->firstOrFail();

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'voting_id' => $voting->id,
            'title' => 'Seminar Teknologi',
            'type' => 'Seminar',
            'description' => 'Seminar teknologi untuk seluruh anggota.',
            'starts_at' => '2026-12-12 09:00:00',
            'location' => 'Ruang Seminar',
            'status' => 'upcoming',
            'image' => null,
        ]);

        $this->actingAs($manager)
            ->get(route('activities.show', $activity))
            ->assertOk()
            ->assertSee('Seminar Teknologi')
            ->assertSee('Ruang Seminar')
            ->assertSee($voting->title);
    }

    public function test_activity_image_is_stored_and_displayed_when_creating(): void
    {
        $manager = $this->createManager();
        $image = UploadedFile::fake()->image('kegiatan.jpg', 800, 600);

        $this->actingAs($manager)
            ->post(route('activities.store'), $this->validPayload(['image' => $image]))
            ->assertRedirect();

        $activity = Activity::query()->firstOrFail();

        $this->assertNotNull($activity->image);
        $this->assertStringStartsWith('activities/', $activity->image);
        Storage::disk('public')->assertExists($activity->image);

        $this->actingAs($manager)
            ->get(route('activities.show', $activity))
            ->assertOk()
            ->assertSee(asset('storage/'.$activity->image), false);
    }

    public function test_activity_validation_rejects_missing_fields_invalid_status_and_duplicate_voting(): void
    {
        $manager = $this->createManager();
        $voting = Voting::factory()->create();
        $this->createActivity(['voting_id' => $voting->id]);

        $this->actingAs($manager)
            ->post(route('activities.store'), [])
            ->assertSessionHasErrors(['title', 'description', 'starts_at', 'status']);

        $this->actingAs($manager)
            ->post(route('activities.store'), $this->validPayload(['status' => 'invalid']))
            ->assertSessionHasErrors([
                'status' => 'Status kegiatan tidak valid.',
            ]);

        $this->actingAs($manager)
            ->post(route('activities.store'), $this->validPayload(['voting_id' => 999999]))
            ->assertSessionHasErrors(['voting_id']);

        $this->actingAs($manager)
            ->post(route('activities.store'), $this->validPayload(['voting_id' => $voting->id]))
            ->assertSessionHasErrors([
                'voting_id' => 'Voting tersebut sudah terhubung dengan kegiatan lain.',
            ]);

        $this->assertDatabaseCount('activities', 1);
    }

    public function test_activity_validation_rejects_invalid_and_oversized_images(): void
    {
        $manager = $this->createManager();

        $this->actingAs($manager)
            ->post(route('activities.store'), $this->validPayload([
                'image' => UploadedFile::fake()->createWithContent('gambar.jpg', 'bukan gambar')->mimeType('text/plain'),
            ]))
            ->assertSessionHasErrors(['image']);

        $this->actingAs($manager)
            ->post(route('activities.store'), $this->validPayload([
                'image' => UploadedFile::fake()->image('besar.jpg')->size(3000),
            ]))
            ->assertSessionHasErrors([
                'image' => 'Ukuran gambar kegiatan tidak boleh lebih dari 2048 kilobyte.',
            ]);

        $this->assertDatabaseCount('activities', 0);
    }

    public function test_manager_can_update_an_activity_and_keep_its_related_voting(): void
    {
        $manager = $this->createManager();
        $voting = Voting::factory()->create();
        $activity = $this->createActivity([
            'voting_id' => $voting->id,
            'title' => 'Judul Lama',
        ]);

        $this->actingAs($manager)
            ->get(route('activities.edit', $activity))
            ->assertOk()
            ->assertSee('Edit Kegiatan')
            ->assertSee('Judul Lama')
            ->assertSee($voting->title);

        $this->actingAs($manager)
            ->put(route('activities.update', $activity), $this->validPayload([
                'title' => 'Judul Baru',
                'status' => 'ongoing',
                'voting_id' => $voting->id,
            ]))
            ->assertRedirect(route('activities.show', $activity))
            ->assertSessionHas('status', 'Kegiatan berhasil diperbarui.');

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'voting_id' => $voting->id,
            'title' => 'Judul Baru',
            'status' => 'ongoing',
        ]);
    }

    public function test_updating_without_a_new_image_keeps_the_image_and_can_remove_it(): void
    {
        $manager = $this->createManager();
        $oldPath = 'activities/gambar-lama.jpg';
        Storage::disk('public')->put($oldPath, 'old-image');

        $activity = $this->createActivity(['image' => $oldPath]);

        $this->actingAs($manager)
            ->put(route('activities.update', $activity), $this->validPayload())
            ->assertRedirect(route('activities.show', $activity));

        $activity->refresh();
        $this->assertSame($oldPath, $activity->image);
        Storage::disk('public')->assertExists($oldPath);

        $this->actingAs($manager)
            ->put(route('activities.update', $activity), $this->validPayload([
                'remove_image' => '1',
            ]))
            ->assertRedirect(route('activities.show', $activity));

        $activity->refresh();
        $this->assertNull($activity->image);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_updating_an_activity_replaces_and_deletes_the_old_image(): void
    {
        $manager = $this->createManager();
        $oldPath = 'activities/gambar-lama.jpg';
        Storage::disk('public')->put($oldPath, 'old-image');

        $activity = $this->createActivity(['image' => $oldPath]);
        $newImage = UploadedFile::fake()->image('gambar-baru.png', 640, 480);

        $this->actingAs($manager)
            ->put(route('activities.update', $activity), $this->validPayload([
                'image' => $newImage,
            ]))
            ->assertRedirect(route('activities.show', $activity));

        $activity->refresh();

        $this->assertNotSame($oldPath, $activity->image);
        $this->assertNotNull($activity->image);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($activity->image);
    }

    public function test_manager_can_delete_an_activity_and_its_image(): void
    {
        $manager = $this->createManager();
        $imagePath = 'activities/gambar-hapus.jpg';
        Storage::disk('public')->put($imagePath, 'image-to-delete');

        $activity = $this->createActivity(['image' => $imagePath]);

        $this->actingAs($manager)
            ->delete(route('activities.destroy', $activity))
            ->assertRedirect(route('activities.index'))
            ->assertSessionHas('status', 'Kegiatan berhasil dihapus.');

        $this->assertDatabaseMissing('activities', ['id' => $activity->id]);
        Storage::disk('public')->assertMissing($imagePath);
    }

    public function test_activity_navigation_link_is_available_to_authorized_users(): void
    {
        $viewer = $this->createViewer();

        $this->actingAs($viewer)
            ->get(route('activities.index'))
            ->assertOk()
            ->assertSee('Manajemen Kegiatan')
            ->assertSee(route('activities.index'), false);
    }

    /**
     * Create a Pengurus who can manage activities.
     */
    private function createManager(): User
    {
        return $this->createUserWithPermissions(
            ['activity.view', 'activity.create', 'activity.update', 'activity.delete'],
            ['position' => 'Pengurus'],
            'Pengurus'
        );
    }

    /**
     * Create an Anggota who can only view activities.
     */
    private function createViewer(): User
    {
        return $this->createUserWithPermissions(
            ['activity.view'],
            [],
            'Anggota'
        );
    }

    /**
     * Create an activity with deterministic defaults.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createActivity(array $attributes = []): Activity
    {
        return Activity::factory()->create(array_merge([
            'title' => 'Workshop Laravel Dasar',
            'type' => 'Workshop',
            'description' => 'Pelatihan dasar Laravel untuk pengurus.',
            'starts_at' => now()->addWeek(),
            'location' => 'Aula Kampus',
            'status' => 'upcoming',
            'image' => null,
        ], $attributes));
    }

    /**
     * Build a valid activity payload.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Seminar Teknologi',
            'type' => 'Seminar',
            'description' => 'Seminar teknologi untuk seluruh anggota.',
            'starts_at' => '2026-12-12 09:00:00',
            'location' => 'Ruang Seminar',
            'status' => 'upcoming',
            'voting_id' => '',
        ], $overrides);
    }
}
