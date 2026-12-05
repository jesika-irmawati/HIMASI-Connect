<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class AnnouncementTest extends TestCase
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

    public function test_announcement_routes_are_registered_at_expected_paths(): void
    {
        $announcement = $this->createAnnouncement();

        $this->assertTrue(Route::has('announcements.index'));
        $this->assertTrue(Route::has('announcements.create'));
        $this->assertTrue(Route::has('announcements.store'));
        $this->assertTrue(Route::has('announcements.show'));
        $this->assertTrue(Route::has('announcements.edit'));
        $this->assertTrue(Route::has('announcements.update'));
        $this->assertTrue(Route::has('announcements.destroy'));
        $this->assertTrue(Route::has('announcements.publish'));
        $this->assertTrue(Route::has('announcements.archive'));

        $this->assertSame(url('/announcements'), route('announcements.index'));
        $this->assertSame(url('/announcements/create'), route('announcements.create'));
        $this->assertSame(url('/announcements/'.$announcement->id), route('announcements.show', $announcement));
        $this->assertSame(url('/announcements/'.$announcement->id.'/edit'), route('announcements.edit', $announcement));
        $this->assertSame(url('/announcements/'.$announcement->id), route('announcements.update', $announcement));
        $this->assertSame(url('/announcements/'.$announcement->id), route('announcements.destroy', $announcement));
        $this->assertSame(url('/announcements/'.$announcement->id.'/publish'), route('announcements.publish', $announcement));
        $this->assertSame(url('/announcements/'.$announcement->id.'/archive'), route('announcements.archive', $announcement));
    }

    public function test_guest_cannot_access_any_announcement_route(): void
    {
        $announcement = $this->createAnnouncement();

        $this->get(route('announcements.index'))->assertRedirect(route('auth.login'));
        $this->get(route('announcements.create'))->assertRedirect(route('auth.login'));
        $this->get(route('announcements.show', $announcement))->assertRedirect(route('auth.login'));
        $this->get(route('announcements.edit', $announcement))->assertRedirect(route('auth.login'));

        $this->post(route('announcements.store'), $this->validPayload())
            ->assertRedirect(route('auth.login'));
        $this->put(route('announcements.update', $announcement), $this->validPayload())
            ->assertRedirect(route('auth.login'));
        $this->patch(route('announcements.publish', $announcement))
            ->assertRedirect(route('auth.login'));
        $this->patch(route('announcements.archive', $announcement))
            ->assertRedirect(route('auth.login'));
        $this->delete(route('announcements.destroy', $announcement))
            ->assertRedirect(route('auth.login'));

        $this->assertDatabaseCount('announcements', 1);
    }

    public function test_inactive_user_is_logged_out_from_announcement_pages(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get(route('announcements.index'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.inactive'));

        $this->assertGuest();
    }

    public function test_user_without_announcement_view_permission_cannot_open_the_index_or_detail(): void
    {
        $user = $this->createUserWithPermissions(
            ['announcement.create'],
            [],
            'Pengelola Tanpa Lihat'
        );
        $announcement = $this->createAnnouncement();

        $this->actingAs($user)
            ->get(route('announcements.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('announcements.show', $announcement))
            ->assertForbidden();
    }

    public function test_viewer_only_sees_published_announcements(): void
    {
        $viewer = $this->createViewer();

        $published = $this->createAnnouncement([
            'title' => 'Pengumuman Terbit',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
        $draft = $this->createAnnouncement([
            'title' => 'Pengumuman Draf',
            'status' => 'draft',
        ]);
        $archived = $this->createAnnouncement([
            'title' => 'Pengumuman Arsip',
            'status' => 'archived',
            'published_at' => now()->subWeek(),
        ]);
        $scheduled = $this->createAnnouncement([
            'title' => 'Pengumuman Terjadwal',
            'status' => 'published',
            'published_at' => now()->addDay(),
        ]);

        $this->actingAs($viewer)
            ->get(route('announcements.index'))
            ->assertOk()
            ->assertSee('Pengumuman Terbit')
            ->assertDontSee('Pengumuman Draf')
            ->assertDontSee('Pengumuman Arsip')
            ->assertDontSee('Pengumuman Terjadwal');

        $this->actingAs($viewer)
            ->get(route('announcements.show', $published))
            ->assertOk()
            ->assertSee('Pengumuman Terbit');

        $this->actingAs($viewer)
            ->get(route('announcements.show', $draft))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->get(route('announcements.show', $archived))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->get(route('announcements.show', $scheduled))
            ->assertForbidden();
    }

    public function test_manager_sees_all_statuses_and_can_filter_announcements(): void
    {
        $manager = $this->createManager();

        $draft = $this->createAnnouncement([
            'title' => 'Draf Rapat Koordinasi',
            'content' => 'Pembahasan program kerja divisi.',
            'category' => 'Kegiatan',
            'is_important' => true,
            'status' => 'draft',
        ]);
        $published = $this->createAnnouncement([
            'title' => 'Informasi Akademik Terbaru',
            'content' => 'Pendaftaran beasiswa semester depan.',
            'category' => 'Akademik',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
        $archived = $this->createAnnouncement([
            'title' => 'Arsip Kegiatan Lama',
            'content' => 'Dokumentasi informasi kegiatan sebelumnya.',
            'category' => 'Umum',
            'status' => 'archived',
            'published_at' => now()->subWeek(),
        ]);

        $this->actingAs($manager)
            ->get(route('announcements.index'))
            ->assertOk()
            ->assertViewHas('announcements', fn ($announcements): bool => $announcements->total() === 3);

        $this->actingAs($manager)
            ->get(route('announcements.index', ['status' => 'draft']))
            ->assertOk()
            ->assertViewHas('announcements', fn ($announcements): bool => $announcements->total() === 1
                && $announcements->first()->is($draft));

        $this->actingAs($manager)
            ->get(route('announcements.index', ['category' => 'Kegiatan']))
            ->assertOk()
            ->assertViewHas('announcements', fn ($announcements): bool => $announcements->total() === 1
                && $announcements->first()->is($draft));

        $this->actingAs($manager)
            ->get(route('announcements.index', ['search' => 'Akademik']))
            ->assertOk()
            ->assertViewHas('announcements', fn ($announcements): bool => $announcements->total() === 1
                && $announcements->first()->is($published));

        $this->actingAs($manager)
            ->get(route('announcements.index', ['important' => '1']))
            ->assertOk()
            ->assertViewHas('announcements', fn ($announcements): bool => $announcements->total() === 1
                && $announcements->first()->is($draft));

        $this->actingAs($manager)
            ->get(route('announcements.index', ['status' => 'invalid']))
            ->assertOk()
            ->assertViewHas('status', null)
            ->assertViewHas('announcements', fn ($announcements): bool => $announcements->total() === 3);

        $this->assertDatabaseHas('announcements', ['id' => $archived->id, 'status' => 'archived']);
    }

    public function test_create_form_shows_announcement_fields_and_activities(): void
    {
        $manager = $this->createManager();
        $activity = Activity::factory()->create(['title' => 'Rapat Tahunan Anggota']);

        $this->actingAs($manager)
            ->get(route('announcements.create'))
            ->assertOk()
            ->assertSee('Buat Pengumuman Baru')
            ->assertSee('name="title"', false)
            ->assertSee('name="content"', false)
            ->assertSee('name="category"', false)
            ->assertSee('name="activity_id"', false)
            ->assertSee('name="is_important"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee($activity->title);
    }

    public function test_manager_can_create_a_draft_announcement_with_activity_and_important_flag(): void
    {
        $manager = $this->createManager();
        $activity = Activity::factory()->create();

        $response = $this->actingAs($manager)
            ->post(route('announcements.store'), $this->validPayload([
                'title' => '  Pengumuman Rapat Anggota  ',
                'activity_id' => $activity->id,
                'is_important' => '1',
            ]));

        $announcement = Announcement::query()->firstOrFail();

        $response
            ->assertRedirect(route('announcements.show', $announcement))
            ->assertSessionHas('status', 'Pengumuman berhasil disimpan sebagai draf.');

        $this->assertSame($manager->id, $announcement->user_id);
        $this->assertSame('Pengumuman Rapat Anggota', $announcement->title);
        $this->assertSame('draft', $announcement->status);
        $this->assertNull($announcement->published_at);
        $this->assertTrue($announcement->is_important);
        $this->assertSame($activity->id, $announcement->activity_id);

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'user_id' => $manager->id,
            'activity_id' => $activity->id,
            'title' => 'Pengumuman Rapat Anggota',
            'category' => 'Kegiatan',
            'status' => 'draft',
            'published_at' => null,
            'is_important' => true,
        ]);
    }

    public function test_announcement_validation_rejects_missing_fields_invalid_category_and_activity(): void
    {
        $manager = $this->createManager();

        $this->actingAs($manager)
            ->post(route('announcements.store'), [])
            ->assertSessionHasErrors(['title', 'content', 'category']);

        $this->actingAs($manager)
            ->post(route('announcements.store'), $this->validPayload(['category' => '']))
            ->assertSessionHasErrors(['category']);

        $this->actingAs($manager)
            ->post(route('announcements.store'), $this->validPayload(['activity_id' => 999999]))
            ->assertSessionHasErrors(['activity_id']);

        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_announcement_validation_rejects_invalid_and_oversized_images(): void
    {
        $manager = $this->createManager();

        $this->actingAs($manager)
            ->post(route('announcements.store'), $this->validPayload([
                'image' => UploadedFile::fake()
                    ->createWithContent('gambar.jpg', 'bukan gambar')
                    ->mimeType('text/plain'),
            ]))
            ->assertSessionHasErrors(['image']);

        $this->actingAs($manager)
            ->post(route('announcements.store'), $this->validPayload([
                'image' => UploadedFile::fake()->image('besar.jpg')->size(3000),
            ]))
            ->assertSessionHasErrors([
                'image' => 'Ukuran gambar pengumuman tidak boleh lebih dari 2048 kilobyte.',
            ]);

        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_announcement_image_is_stored_and_displayed_when_creating(): void
    {
        $manager = $this->createManager();
        $image = UploadedFile::fake()->image('pengumuman.jpg', 800, 600);

        $this->actingAs($manager)
            ->post(route('announcements.store'), $this->validPayload(['image' => $image]))
            ->assertRedirect();

        $announcement = Announcement::query()->firstOrFail();

        $this->assertNotNull($announcement->image);
        $this->assertStringStartsWith('announcements/', $announcement->image);
        Storage::disk('public')->assertExists($announcement->image);

        $this->actingAs($manager)
            ->get(route('announcements.show', $announcement))
            ->assertOk()
            ->assertSee(asset('storage/'.$announcement->image), false);
    }

    public function test_manager_can_update_an_announcement_and_keep_its_image(): void
    {
        $manager = $this->createManager();
        $activity = Activity::factory()->create();
        $oldPath = 'announcements/gambar-lama.jpg';
        Storage::disk('public')->put($oldPath, 'old-image');

        $announcement = $this->createAnnouncement([
            'title' => 'Judul Lama',
            'image' => $oldPath,
        ]);

        $this->actingAs($manager)
            ->put(route('announcements.update', $announcement), $this->validPayload([
                'title' => 'Judul Baru',
                'category' => 'Kegiatan',
                'activity_id' => $activity->id,
            ]))
            ->assertRedirect(route('announcements.show', $announcement))
            ->assertSessionHas('status', 'Pengumuman berhasil diperbarui.');

        $announcement->refresh();

        $this->assertSame('Judul Baru', $announcement->title);
        $this->assertSame('Kegiatan', $announcement->category);
        $this->assertSame($activity->id, $announcement->activity_id);
        $this->assertSame($oldPath, $announcement->image);
        Storage::disk('public')->assertExists($oldPath);

        $this->actingAs($manager)
            ->put(route('announcements.update', $announcement), $this->validPayload([
                'remove_image' => '1',
            ]))
            ->assertRedirect(route('announcements.show', $announcement));

        $announcement->refresh();

        $this->assertNull($announcement->image);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_updating_an_announcement_replaces_and_deletes_the_old_image(): void
    {
        $manager = $this->createManager();
        $oldPath = 'announcements/gambar-lama.jpg';
        Storage::disk('public')->put($oldPath, 'old-image');

        $announcement = $this->createAnnouncement(['image' => $oldPath]);
        $newImage = UploadedFile::fake()->image('gambar-baru.png', 640, 480);

        $this->actingAs($manager)
            ->put(route('announcements.update', $announcement), $this->validPayload([
                'image' => $newImage,
            ]))
            ->assertRedirect(route('announcements.show', $announcement));

        $announcement->refresh();

        $this->assertNotSame($oldPath, $announcement->image);
        $this->assertNotNull($announcement->image);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($announcement->image);
    }

    public function test_manager_can_publish_an_announcement(): void
    {
        $manager = $this->createManager();
        $announcement = $this->createAnnouncement([
            'status' => 'draft',
            'published_at' => null,
        ]);

        $this->actingAs($manager)
            ->patch(route('announcements.publish', $announcement))
            ->assertRedirect(route('announcements.show', $announcement))
            ->assertSessionHas('status', 'Pengumuman berhasil diterbitkan.');

        $announcement->refresh();

        $this->assertSame('published', $announcement->status);
        $this->assertSame('2026-12-05 10:00:00', $announcement->published_at->format('Y-m-d H:i:s'));

        $this->actingAs($manager)
            ->get(route('announcements.show', $announcement))
            ->assertOk()
            ->assertSee('Terbit');
    }

    public function test_user_without_publish_permission_cannot_publish_an_announcement(): void
    {
        $viewer = $this->createViewer();
        $announcement = $this->createAnnouncement(['status' => 'draft']);

        $this->actingAs($viewer)
            ->patch(route('announcements.publish', $announcement))
            ->assertForbidden();

        $this->assertSame('draft', $announcement->fresh()->status);
    }

    public function test_manager_can_archive_an_announcement(): void
    {
        $manager = $this->createManager();
        $announcement = $this->createAnnouncement([
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $this->actingAs($manager)
            ->patch(route('announcements.archive', $announcement))
            ->assertRedirect(route('announcements.show', $announcement))
            ->assertSessionHas('status', 'Pengumuman berhasil diarsipkan.');

        $announcement->refresh();

        $this->assertSame('archived', $announcement->status);
        $this->assertNotNull($announcement->published_at);

        $this->actingAs($manager)
            ->get(route('announcements.show', $announcement))
            ->assertOk()
            ->assertSee('Arsip');
    }

    public function test_user_without_archive_permission_cannot_archive_an_announcement(): void
    {
        $viewer = $this->createViewer();
        $announcement = $this->createAnnouncement([
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $this->actingAs($viewer)
            ->patch(route('announcements.archive', $announcement))
            ->assertForbidden();

        $this->assertSame('published', $announcement->fresh()->status);
    }

    public function test_manager_can_delete_an_announcement_and_its_image(): void
    {
        $manager = $this->createManager();
        $imagePath = 'announcements/gambar-hapus.jpg';
        Storage::disk('public')->put($imagePath, 'image-to-delete');

        $announcement = $this->createAnnouncement(['image' => $imagePath]);

        $this->actingAs($manager)
            ->delete(route('announcements.destroy', $announcement))
            ->assertRedirect(route('announcements.index'))
            ->assertSessionHas('status', 'Pengumuman berhasil dihapus.');

        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
        Storage::disk('public')->assertMissing($imagePath);
    }

    public function test_user_without_delete_permission_cannot_delete_an_announcement(): void
    {
        $viewer = $this->createViewer();
        $announcement = $this->createAnnouncement();

        $this->actingAs($viewer)
            ->delete(route('announcements.destroy', $announcement))
            ->assertForbidden();

        $this->assertDatabaseHas('announcements', ['id' => $announcement->id]);
    }

    public function test_viewer_cannot_create_or_update_announcements(): void
    {
        $viewer = $this->createViewer();
        $announcement = $this->createAnnouncement();

        $this->actingAs($viewer)
            ->get(route('announcements.create'))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post(route('announcements.store'), $this->validPayload())
            ->assertForbidden();

        $this->actingAs($viewer)
            ->get(route('announcements.edit', $announcement))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->put(route('announcements.update', $announcement), $this->validPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('announcements', 1);
    }

    public function test_announcement_index_is_paginated(): void
    {
        $viewer = $this->createViewer();

        foreach (range(1, 10) as $number) {
            $this->createAnnouncement([
                'title' => 'Pengumuman Uji '.$number,
                'status' => 'published',
                'published_at' => now()->subDay(),
            ]);
        }

        $this->actingAs($viewer)
            ->get(route('announcements.index'))
            ->assertOk()
            ->assertViewHas('announcements', function ($announcements): bool {
                return $announcements->count() === 9 && $announcements->total() === 10;
            });

        $this->actingAs($viewer)
            ->get(route('announcements.index', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('announcements', function ($announcements): bool {
                return $announcements->count() === 1 && $announcements->total() === 10;
            });
    }

    public function test_announcement_navigation_link_is_available_to_authorized_users(): void
    {
        $viewer = $this->createViewer();

        $this->actingAs($viewer)
            ->get(route('announcements.index'))
            ->assertOk()
            ->assertSee('Pengumuman Kegiatan')
            ->assertSee(route('announcements.index'), false);
    }

    /**
     * Create a Pengurus who can manage announcements.
     */
    private function createManager(): User
    {
        return $this->createUserWithPermissions(
            [
                'announcement.view',
                'announcement.create',
                'announcement.update',
                'announcement.delete',
                'announcement.publish',
                'announcement.archive',
            ],
            ['position' => 'Pengurus'],
            'Pengurus'
        );
    }

    /**
     * Create an Anggota who can only view announcements.
     */
    private function createViewer(): User
    {
        return $this->createUserWithPermissions(
            ['announcement.view'],
            [],
            'Anggota'
        );
    }

    /**
     * Create an announcement with deterministic defaults.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createAnnouncement(array $attributes = []): Announcement
    {
        return Announcement::factory()->create(array_merge([
            'user_id' => User::factory()->create()->id,
            'title' => 'Pengumuman Uji',
            'content' => 'Isi pengumuman uji.',
            'category' => 'Umum',
            'image' => null,
            'is_important' => false,
            'status' => 'draft',
            'published_at' => null,
        ], $attributes));
    }

    /**
     * Build a valid announcement payload.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Pengumuman Rapat Anggota',
            'content' => 'Rapat anggota akan dilaksanakan pada hari Sabtu di aula kampus.',
            'category' => 'Kegiatan',
            'activity_id' => '',
            'is_important' => '0',
        ], $overrides);
    }
}
