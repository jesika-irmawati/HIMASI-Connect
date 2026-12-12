<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Document;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-05 10:00:00');
        Storage::fake('private');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_document_routes_are_registered_at_expected_paths(): void
    {
        $document = $this->createDocument();

        $this->assertTrue(Route::has('documents.index'));
        $this->assertTrue(Route::has('documents.create'));
        $this->assertTrue(Route::has('documents.store'));
        $this->assertTrue(Route::has('documents.show'));
        $this->assertTrue(Route::has('documents.edit'));
        $this->assertTrue(Route::has('documents.update'));
        $this->assertTrue(Route::has('documents.destroy'));
        $this->assertTrue(Route::has('documents.download'));

        $this->assertSame(url('/documents'), route('documents.index'));
        $this->assertSame(url('/documents/create'), route('documents.create'));
        $this->assertSame(url('/documents/'.$document->id), route('documents.show', $document));
        $this->assertSame(url('/documents/'.$document->id.'/edit'), route('documents.edit', $document));
        $this->assertSame(url('/documents/'.$document->id), route('documents.update', $document));
        $this->assertSame(url('/documents/'.$document->id), route('documents.destroy', $document));
        $this->assertSame(url('/documents/'.$document->id.'/download'), route('documents.download', $document));
    }

    public function test_guest_cannot_access_any_document_route(): void
    {
        $document = $this->createDocument();
        $payload = $this->validPayload([
            'file' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ]);

        $this->get(route('documents.index'))->assertRedirect(route('auth.login'));
        $this->get(route('documents.create'))->assertRedirect(route('auth.login'));
        $this->get(route('documents.show', $document))->assertRedirect(route('auth.login'));
        $this->get(route('documents.edit', $document))->assertRedirect(route('auth.login'));
        $this->get(route('documents.download', $document))->assertRedirect(route('auth.login'));

        $this->post(route('documents.store'), $payload)->assertRedirect(route('auth.login'));
        $this->put(route('documents.update', $document), $payload)->assertRedirect(route('auth.login'));
        $this->delete(route('documents.destroy', $document))->assertRedirect(route('auth.login'));

        $this->assertDatabaseCount('documents', 1);
    }

    public function test_inactive_user_is_logged_out_from_document_pages(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get(route('documents.index'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.inactive'));

        $this->assertGuest();
    }

    public function test_user_without_document_view_permission_cannot_open_index_or_detail(): void
    {
        $user = $this->createUserWithPermissions(
            ['document.create'],
            [],
            'Pengelola Tanpa Lihat'
        );
        $document = $this->createDocument();

        $this->actingAs($user)
            ->get(route('documents.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('documents.show', $document))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('documents.download', $document))
            ->assertForbidden();
    }

    public function test_document_index_lists_documents_and_supports_search(): void
    {
        $viewer = $this->createViewer();

        $proposal = $this->createDocument([
            'title' => 'Proposal Kegiatan Tahunan',
            'description' => 'Rencana kegiatan tahunan organisasi.',
            'file_name' => 'proposal-kegiatan.pdf',
        ]);
        $report = $this->createDocument([
            'title' => 'Laporan Keuangan Semester',
            'description' => 'Rekap keuangan semester ganjil.',
            'file_name' => 'laporan-keuangan.pdf',
        ]);
        $minutes = $this->createDocument([
            'title' => 'Notulen Rapat Pengurus',
            'description' => 'Hasil pembahasan rapat pengurus.',
            'file_name' => 'notulen-rapat.pdf',
        ]);

        $this->actingAs($viewer)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee('Proposal Kegiatan Tahunan')
            ->assertSee('Laporan Keuangan Semester')
            ->assertSee('Notulen Rapat Pengurus')
            ->assertSee('Manajemen Dokumentasi');

        $this->actingAs($viewer)
            ->get(route('documents.index', ['search' => 'Proposal']))
            ->assertOk()
            ->assertViewHas('documents', fn ($documents): bool => $documents->total() === 1
                && $documents->first()->is($proposal));

        $this->actingAs($viewer)
            ->get(route('documents.index', ['search' => 'keuangan']))
            ->assertOk()
            ->assertViewHas('documents', fn ($documents): bool => $documents->total() === 1
                && $documents->first()->is($report));

        $this->actingAs($viewer)
            ->get(route('documents.index', ['search' => 'notulen']))
            ->assertOk()
            ->assertViewHas('documents', fn ($documents): bool => $documents->total() === 1
                && $documents->first()->is($minutes));

        $this->actingAs($viewer)
            ->get(route('documents.index', ['search' => 'tidak ditemukan']))
            ->assertOk()
            ->assertViewHas('documents', fn ($documents): bool => $documents->total() === 0)
            ->assertSee('Belum ada dokumentasi');
    }

    public function test_document_index_filters_by_type_activity_and_date(): void
    {
        $viewer = $this->createViewer();
        $activityA = Activity::factory()->create(['title' => 'Rapat Koordinasi']);
        $activityB = Activity::factory()->create(['title' => 'Workshop Anggota']);

        $lpj = $this->createDocument([
            'title' => 'LPJ Rapat Koordinasi',
            'type' => 'LPJ',
            'activity_id' => $activityA->id,
            'created_at' => Carbon::parse('2026-12-01 09:00:00'),
        ]);
        $proposal = $this->createDocument([
            'title' => 'Proposal Workshop',
            'type' => 'Proposal',
            'activity_id' => $activityB->id,
            'created_at' => Carbon::parse('2026-12-03 09:00:00'),
        ]);
        $report = $this->createDocument([
            'title' => 'Laporan Akhir',
            'type' => 'Laporan',
            'activity_id' => null,
            'created_at' => Carbon::parse('2026-12-05 09:00:00'),
        ]);

        $this->actingAs($viewer)
            ->get(route('documents.index', ['type' => 'LPJ']))
            ->assertOk()
            ->assertViewHas('documents', fn ($documents): bool => $documents->total() === 1
                && $documents->first()->is($lpj));

        $this->actingAs($viewer)
            ->get(route('documents.index', ['activity_id' => $activityA->id]))
            ->assertOk()
            ->assertViewHas('documents', fn ($documents): bool => $documents->total() === 1
                && $documents->first()->is($lpj));

        $this->actingAs($viewer)
            ->get(route('documents.index', [
                'date_from' => '2026-12-03',
                'date_to' => '2026-12-04',
            ]))
            ->assertOk()
            ->assertViewHas('documents', fn ($documents): bool => $documents->total() === 1
                && $documents->first()->is($proposal));

        $this->actingAs($viewer)
            ->get(route('documents.index', ['date_from' => '2026-12-05']))
            ->assertOk()
            ->assertViewHas('documents', fn ($documents): bool => $documents->total() === 1
                && $documents->first()->is($report));

        $this->actingAs($viewer)
            ->get(route('documents.index', ['date_to' => '2026-12-01']))
            ->assertOk()
            ->assertViewHas('documents', fn ($documents): bool => $documents->total() === 1
                && $documents->first()->is($lpj));

        $this->actingAs($viewer)
            ->get(route('documents.index', [
                'activity_id' => 'bukan-angka',
                'date_from' => '2026-02-30',
                'date_to' => 'bukan-tanggal',
                'type' => '',
            ]))
            ->assertOk()
            ->assertViewHas('activityId', null)
            ->assertViewHas('dateFrom', null)
            ->assertViewHas('dateTo', null)
            ->assertViewHas('type', null)
            ->assertViewHas('documents', fn ($documents): bool => $documents->total() === 3);

        $this->actingAs($viewer)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertViewHas('typeCounts', function ($typeCounts): bool {
                return $typeCounts->contains(
                    fn ($row): bool => $row->type === 'LPJ' && (int) $row->total === 1
                ) && $typeCounts->contains(
                    fn ($row): bool => $row->type === 'Proposal' && (int) $row->total === 1
                );
            });
    }

    public function test_document_index_is_paginated(): void
    {
        $viewer = $this->createViewer();

        Document::factory()
            ->count(10)
            ->create(['user_id' => $viewer->id]);

        $this->actingAs($viewer)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertViewHas('documents', function ($documents): bool {
                return $documents->count() === 9 && $documents->total() === 10;
            });

        $this->actingAs($viewer)
            ->get(route('documents.index', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('documents', function ($documents): bool {
                return $documents->count() === 1 && $documents->total() === 10;
            });
    }

    public function test_create_form_shows_document_fields_and_activities(): void
    {
        $manager = $this->createManager();
        $activity = Activity::factory()->create(['title' => 'Rapat Tahunan Anggota']);

        $this->actingAs($manager)
            ->get(route('documents.create'))
            ->assertOk()
            ->assertSee('Unggah Dokumentasi Baru')
            ->assertSee('name="title"', false)
            ->assertSee('name="type"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="activity_id"', false)
            ->assertSee('name="file"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('Maksimal 10 MB')
            ->assertSee($activity->title);
    }

    public function test_edit_form_shows_current_document_and_file(): void
    {
        $manager = $this->createManager();
        $activity = Activity::factory()->create(['title' => 'Rapat Koordinasi']);
        $document = $this->createDocument([
            'title' => 'Dokumentasi Edit',
            'type' => 'LPJ',
            'description' => 'Deskripsi dokumentasi edit.',
            'activity_id' => $activity->id,
            'file_path' => 'documents/edit.pdf',
            'file_name' => 'edit.pdf',
            'file_mime' => 'application/pdf',
            'file_size' => 2048,
        ]);

        $this->actingAs($manager)
            ->get(route('documents.edit', $document))
            ->assertOk()
            ->assertSee('Edit Dokumentasi')
            ->assertSee('name="title"', false)
            ->assertSee('name="type"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="activity_id"', false)
            ->assertSee('name="file"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('edit.pdf')
            ->assertSee('2 KB')
            ->assertSee('File saat ini tetap digunakan jika tidak ada file baru yang dipilih.')
            ->assertSee(route('documents.update', $document), false)
            ->assertSee($activity->title);
    }

    public function test_manager_can_upload_a_document_with_metadata(): void
    {
        $manager = $this->createManager();
        $otherUser = User::factory()->create();
        $activity = Activity::factory()->create();

        $file = UploadedFile::fake()->create('LPJ Rapat.pdf', 512, 'application/pdf');

        $response = $this->actingAs($manager)
            ->post(route('documents.store'), $this->validPayload([
                'title' => '  LPJ Rapat Anggota  ',
                'type' => 'LPJ',
                'description' => '  Laporan pertanggungjawaban kegiatan.  ',
                'activity_id' => $activity->id,
                'file' => $file,
                'user_id' => $otherUser->id,
                'file_path' => 'documents/evil.pdf',
                'file_name' => 'evil.pdf',
                'file_mime' => 'text/plain',
                'file_size' => 1,
            ]));

        $document = Document::query()->firstOrFail();

        $response
            ->assertRedirect(route('documents.show', $document))
            ->assertSessionHas('status', 'Dokumentasi berhasil diunggah.');

        $this->assertSame($manager->id, $document->user_id);
        $this->assertSame('LPJ Rapat Anggota', $document->title);
        $this->assertSame('LPJ', $document->type);
        $this->assertSame('Laporan pertanggungjawaban kegiatan.', $document->description);
        $this->assertSame($activity->id, $document->activity_id);
        $this->assertSame('LPJ Rapat.pdf', $document->file_name);
        $this->assertSame('application/pdf', $document->file_mime);
        $this->assertSame(512 * 1024, $document->file_size);
        $this->assertSame('512 KB', $document->fileSizeLabel());
        $this->assertNotSame('documents/evil.pdf', $document->file_path);
        $this->assertStringStartsWith('documents/', $document->file_path);

        Storage::disk('private')->assertExists($document->file_path);

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'user_id' => $manager->id,
            'activity_id' => $activity->id,
            'title' => 'LPJ Rapat Anggota',
            'type' => 'LPJ',
            'file_name' => 'LPJ Rapat.pdf',
        ]);
    }

    public function test_document_validation_rejects_missing_fields_invalid_activity_and_invalid_file(): void
    {
        $manager = $this->createManager();
        $validFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');

        $this->actingAs($manager)
            ->post(route('documents.store'), [])
            ->assertSessionHasErrors(['title', 'type', 'file']);

        $this->actingAs($manager)
            ->post(route('documents.store'), $this->validPayload([
                'activity_id' => 999999,
                'file' => $validFile,
            ]))
            ->assertSessionHasErrors(['activity_id']);

        $this->actingAs($manager)
            ->post(route('documents.store'), $this->validPayload([
                'file' => UploadedFile::fake()->create('dokumen.exe', 100, 'application/x-msdownload'),
            ]))
            ->assertSessionHasErrors(['file']);

        $this->actingAs($manager)
            ->post(route('documents.store'), $this->validPayload([
                'file' => UploadedFile::fake()->create('besar.pdf', 10241, 'application/pdf'),
            ]))
            ->assertSessionHasErrors([
                'file' => 'Ukuran file dokumentasi tidak boleh lebih dari 10240 kilobyte.',
            ]);

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_manager_can_update_document_metadata_without_replacing_the_file(): void
    {
        $manager = $this->createManager();
        $activity = Activity::factory()->create();
        $oldPath = 'documents/gambar-lama.pdf';
        Storage::disk('private')->put($oldPath, 'old-content');

        $document = $this->createDocument([
            'title' => 'Judul Lama',
            'type' => 'Umum',
            'description' => 'Deskripsi lama.',
            'file_path' => $oldPath,
            'file_name' => 'gambar-lama.pdf',
            'file_mime' => 'application/pdf',
            'file_size' => 2048,
        ]);

        $this->actingAs($manager)
            ->put(route('documents.update', $document), $this->validPayload([
                'title' => 'Judul Baru',
                'type' => 'Laporan',
                'description' => 'Deskripsi baru.',
                'activity_id' => $activity->id,
            ]))
            ->assertRedirect(route('documents.show', $document))
            ->assertSessionHas('status', 'Dokumentasi berhasil diperbarui.');

        $document->refresh();

        $this->assertSame('Judul Baru', $document->title);
        $this->assertSame('Laporan', $document->type);
        $this->assertSame('Deskripsi baru.', $document->description);
        $this->assertSame($activity->id, $document->activity_id);
        $this->assertSame($oldPath, $document->file_path);
        $this->assertSame('gambar-lama.pdf', $document->file_name);
        $this->assertSame(2048, $document->file_size);
        Storage::disk('private')->assertExists($oldPath);

        $this->actingAs($manager)
            ->put(route('documents.update', $document), $this->validPayload([
                'title' => 'Judul Baru',
                'type' => 'Laporan',
                'activity_id' => '',
            ]))
            ->assertRedirect(route('documents.show', $document));

        $document->refresh();

        $this->assertNull($document->activity_id);
        $this->assertSame($oldPath, $document->file_path);
        Storage::disk('private')->assertExists($oldPath);
    }

    public function test_updating_document_with_new_file_replaces_and_deletes_the_old_file(): void
    {
        $manager = $this->createManager();
        $oldPath = 'documents/lama.pdf';
        Storage::disk('private')->put($oldPath, 'old-content');

        $document = $this->createDocument([
            'file_path' => $oldPath,
            'file_name' => 'lama.pdf',
            'file_mime' => 'application/pdf',
            'file_size' => 1024,
        ]);

        $newFile = UploadedFile::fake()->create('baru.pdf', 256, 'application/pdf');

        $this->actingAs($manager)
            ->put(route('documents.update', $document), $this->validPayload([
                'file' => $newFile,
            ]))
            ->assertRedirect(route('documents.show', $document));

        $document->refresh();

        $this->assertNotSame($oldPath, $document->file_path);
        $this->assertStringStartsWith('documents/', $document->file_path);
        $this->assertSame('baru.pdf', $document->file_name);
        $this->assertSame('application/pdf', $document->file_mime);
        $this->assertSame(256 * 1024, $document->file_size);
        Storage::disk('private')->assertMissing($oldPath);
        Storage::disk('private')->assertExists($document->file_path);
    }

    public function test_manager_can_delete_document_and_its_file_without_deleting_unrelated_files(): void
    {
        $manager = $this->createManager();
        $filePath = 'documents/hapus.pdf';
        $unrelatedPath = 'documents/lain.pdf';
        Storage::disk('private')->put($filePath, 'delete-me');
        Storage::disk('private')->put($unrelatedPath, 'keep-me');

        $document = $this->createDocument([
            'file_path' => $filePath,
            'file_name' => 'hapus.pdf',
        ]);

        $this->actingAs($manager)
            ->delete(route('documents.destroy', $document))
            ->assertRedirect(route('documents.index'))
            ->assertSessionHas('status', 'Dokumentasi berhasil dihapus.');

        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
        Storage::disk('private')->assertMissing($filePath);
        Storage::disk('private')->assertExists($unrelatedPath);
    }

    public function test_authorized_user_can_download_document(): void
    {
        $viewer = $this->createViewer();
        $filePath = 'documents/unduh.pdf';
        Storage::disk('private')->put($filePath, 'isi dokumen');

        $document = $this->createDocument([
            'file_path' => $filePath,
            'file_name' => 'unduh.pdf',
            'file_mime' => 'application/pdf',
        ]);

        $this->actingAs($viewer)
            ->get(route('documents.download', $document))
            ->assertOk()
            ->assertDownload('unduh.pdf')
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_user_without_download_permission_cannot_download_document(): void
    {
        $viewerWithoutDownload = $this->createUserWithPermissions(
            ['document.view'],
            [],
            'Anggota Tanpa Unduh'
        );
        $downloaderWithoutView = $this->createUserWithPermissions(
            ['document.download'],
            [],
            'Pengunduh Tanpa Lihat'
        );
        $document = $this->createDocument([
            'file_path' => 'documents/terlindungi.pdf',
            'file_name' => 'terlindungi.pdf',
        ]);
        Storage::disk('private')->put($document->file_path, 'protected');

        $this->actingAs($viewerWithoutDownload)
            ->get(route('documents.download', $document))
            ->assertForbidden();

        $this->actingAs($downloaderWithoutView)
            ->get(route('documents.download', $document))
            ->assertForbidden();
    }

    public function test_document_file_is_not_available_through_public_storage_url(): void
    {
        $viewer = $this->createViewer();
        $document = $this->createDocument([
            'file_path' => 'documents/rahasia.pdf',
            'file_name' => 'rahasia.pdf',
        ]);
        Storage::disk('private')->put($document->file_path, 'private-content');

        $this->actingAs($viewer)
            ->get('/storage/'.$document->file_path)
            ->assertNotFound();
    }

    public function test_download_returns_not_found_when_file_is_missing(): void
    {
        $viewer = $this->createViewer();
        $document = $this->createDocument([
            'file_path' => 'documents/hilang.pdf',
            'file_name' => 'hilang.pdf',
        ]);

        $this->actingAs($viewer)
            ->get(route('documents.download', $document))
            ->assertNotFound();
    }

    public function test_user_without_create_update_or_delete_permission_is_forbidden(): void
    {
        $viewer = $this->createViewer();
        $document = $this->createDocument([
            'file_path' => 'documents/terkunci.pdf',
            'file_name' => 'terkunci.pdf',
        ]);
        Storage::disk('private')->put($document->file_path, 'locked');

        $this->actingAs($viewer)
            ->get(route('documents.create'))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post(route('documents.store'), $this->validPayload())
            ->assertForbidden();

        $this->actingAs($viewer)
            ->get(route('documents.edit', $document))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->put(route('documents.update', $document), $this->validPayload())
            ->assertForbidden();

        $this->actingAs($viewer)
            ->delete(route('documents.destroy', $document))
            ->assertForbidden();

        $this->assertDatabaseCount('documents', 1);
        Storage::disk('private')->assertExists($document->file_path);
    }

    public function test_document_show_page_displays_metadata_and_permission_aware_actions(): void
    {
        $manager = $this->createManager();
        $filePath = 'documents/tampil.pdf';
        Storage::disk('private')->put($filePath, 'content');

        $document = $this->createDocument([
            'title' => 'Dokumentasi Tampil',
            'type' => 'LPJ',
            'description' => 'Deskripsi dokumentasi tampil.',
            'file_path' => $filePath,
            'file_name' => 'tampil.pdf',
            'file_mime' => 'application/pdf',
            'file_size' => 1024,
        ]);

        $this->actingAs($manager)
            ->get(route('documents.show', $document))
            ->assertOk()
            ->assertSee('Dokumentasi Tampil')
            ->assertSee('LPJ')
            ->assertSee('Deskripsi dokumentasi tampil.')
            ->assertSee('tampil.pdf')
            ->assertSee('1 KB')
            ->assertSee(route('documents.download', $document), false)
            ->assertDontSee(route('documents.edit', $document), false)
            ->assertDontSee('action="'.route('documents.destroy', $document).'"', false)
            ->assertDontSee(asset('storage/'.$document->file_path), false);
        $viewer = $this->createViewer();

        $this->actingAs($viewer)
            ->get(route('documents.show', $document))
            ->assertOk()
            ->assertSee(route('documents.download', $document), false)
            ->assertDontSee(route('documents.edit', $document), false)
            ->assertDontSee('action="'.route('documents.destroy', $document).'"', false);
    }

    public function test_document_navigation_link_is_available_to_authorized_users(): void
    {
        $viewer = $this->createViewer();

        $this->actingAs($viewer)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee('Manajemen Dokumentasi')
            ->assertSee(route('documents.index'), false);
    }

    /**
     * Create a Pengurus who can manage documents.
     */
    private function createManager(): User
    {
        return $this->createUserWithPermissions(
            [
                'document.view',
                'document.create',
                'document.update',
                'document.delete',
                'document.download',
            ],
            ['position' => 'Pengurus'],
            'Pengurus'
        );
    }

    /**
     * Create an Anggota who can view and download documents.
     */
    private function createViewer(): User
    {
        return $this->createUserWithPermissions(
            ['document.view', 'document.download'],
            [],
            'Anggota'
        );
    }

    /**
     * Create a document with deterministic defaults.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createDocument(array $attributes = []): Document
    {
        return Document::factory()->create(array_merge([
            'user_id' => User::factory()->create()->id,
            'activity_id' => null,
            'title' => 'Dokumentasi Uji',
            'type' => 'Umum',
            'description' => 'Deskripsi dokumentasi uji.',
            'file_path' => 'documents/dokumen-uji.pdf',
            'file_name' => 'dokumen-uji.pdf',
            'file_mime' => 'application/pdf',
            'file_size' => 1024,
        ], $attributes));
    }

    /**
     * Build a valid document payload without a file.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Dokumentasi Rapat Anggota',
            'type' => 'LPJ',
            'description' => 'Laporan pertanggungjawaban kegiatan.',
            'activity_id' => '',
        ], $overrides);
    }
}
