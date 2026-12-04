<?php

namespace Tests\Feature;

use App\Models\Discussion;
use App\Models\Message;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class ForumTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-03 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_forum_route_is_registered_at_expected_path(): void
    {
        $this->assertTrue(Route::has('forum.index'));
        $this->assertSame(url('/forum'), route('forum.index'));
    }

    public function test_guest_cannot_access_forum(): void
    {
        $this->get(route('forum.index'))
            ->assertRedirect(route('auth.login'));

        $this->getJson(route('forum.index'))
            ->assertUnauthorized();
    }

    public function test_inactive_user_is_logged_out_and_redirected_from_forum(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get(route('forum.index'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.inactive'));

        $this->assertGuest();
    }

    public function test_user_without_forum_view_permission_is_forbidden(): void
    {
        $user = $this->createUserWithPermissions(['voting.view']);

        $this->actingAs($user)
            ->get(route('forum.index'))
            ->assertForbidden();
    }

    public function test_user_with_forum_view_permission_can_view_forum_index(): void
    {
        $user = $this->createUserWithPermissions(['forum.view'], ['name' => 'Anggota Forum']);
        $author = User::factory()->create(['name' => 'Penulis Forum Uji']);

        $discussion = Discussion::factory()->create([
            'user_id' => $author->id,
            'title' => 'Diskusi Pertama Uji',
            'description' => 'Deskripsi diskusi pertama untuk pengujian.',
        ]);

        Message::factory()->create([
            'discussion_id' => $discussion->id,
            'user_id' => $author->id,
        ]);

        $this->actingAs($user)
            ->get(route('forum.index'))
            ->assertOk()
            ->assertSee('Forum Diskusi HIMASI')
            ->assertSee('Diskusi Pertama Uji')
            ->assertSee('Penulis Forum Uji')
            ->assertSee('1 tanggapan')
            ->assertSee(route('forum.index'));
    }

    public function test_forum_search_matches_title_and_description(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);

        Discussion::factory()->create([
            'title' => 'Transparansi Anggaran',
            'description' => 'Pembahasan laporan keuangan organisasi.',
        ]);

        Discussion::factory()->create([
            'title' => 'Kegiatan Sosial',
            'description' => 'Membahas transparansi dana kegiatan sosial.',
        ]);

        Discussion::factory()->create([
            'title' => 'Topik Tidak Relevan',
            'description' => 'Pembahasan yang tidak berkaitan.',
        ]);

        $this->actingAs($user)
            ->get(route('forum.index', ['search' => 'Anggaran']))
            ->assertOk()
            ->assertSee('Transparansi Anggaran')
            ->assertDontSee('Kegiatan Sosial')
            ->assertDontSee('Topik Tidak Relevan');

        $this->actingAs($user)
            ->get(route('forum.index', ['search' => 'transparansi']))
            ->assertOk()
            ->assertSee('Transparansi Anggaran')
            ->assertSee('Kegiatan Sosial')
            ->assertDontSee('Topik Tidak Relevan');
    }

    public function test_forum_filters_by_category_and_status(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);

        Discussion::factory()->create([
            'title' => 'Diskusi Umum Terbuka',
            'category' => 'Umum',
            'status' => 'open',
        ]);

        Discussion::factory()->create([
            'title' => 'Diskusi Akademik Terbuka',
            'category' => 'Akademik',
            'status' => 'open',
        ]);

        Discussion::factory()->create([
            'title' => 'Diskusi Akademik Ditutup',
            'category' => 'Akademik',
            'status' => 'closed',
        ]);

        $this->actingAs($user)
            ->get(route('forum.index', ['category' => 'Akademik']))
            ->assertOk()
            ->assertSee('Diskusi Akademik Terbuka')
            ->assertSee('Diskusi Akademik Ditutup')
            ->assertDontSee('Diskusi Umum Terbuka');

        $this->actingAs($user)
            ->get(route('forum.index', ['category' => 'Akademik', 'status' => 'closed']))
            ->assertOk()
            ->assertSee('Diskusi Akademik Ditutup')
            ->assertDontSee('Diskusi Akademik Terbuka')
            ->assertDontSee('Diskusi Umum Terbuka');
    }

    public function test_invalid_forum_filters_are_ignored(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);

        Discussion::factory()->create([
            'title' => 'Diskusi Valid Satu',
            'category' => 'Umum',
            'status' => 'open',
        ]);

        Discussion::factory()->create([
            'title' => 'Diskusi Valid Dua',
            'category' => 'Akademik',
            'status' => 'closed',
        ]);

        $this->actingAs($user)
            ->get(route('forum.index', [
                'category' => 'Kategori Tidak Ada',
                'status' => 'arsip',
            ]))
            ->assertOk()
            ->assertSee('Diskusi Valid Satu')
            ->assertSee('Diskusi Valid Dua')
            ->assertViewHas('category', null)
            ->assertViewHas('status', null);
    }

    public function test_forum_lists_discussions_from_newest_to_oldest(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);

        $older = Discussion::factory()->create(['title' => 'Diskusi Lama Uji']);
        $older->forceFill(['created_at' => now()->subDays(2)])->save();

        $newer = Discussion::factory()->create(['title' => 'Diskusi Baru Uji']);
        $newer->forceFill(['created_at' => now()->subDay()])->save();

        $this->actingAs($user)
            ->get(route('forum.index'))
            ->assertOk()
            ->assertSeeInOrder(['Diskusi Baru Uji', 'Diskusi Lama Uji']);
    }

    public function test_forum_is_paginated_ten_per_page_and_preserves_query_string(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);

        for ($index = 1; $index <= 12; $index++) {
            $discussion = Discussion::factory()->create([
                'title' => sprintf('Diskusi Paginasi %02d', $index),
            ]);

            $discussion->forceFill([
                'created_at' => now()->subMinutes(13 - $index),
            ])->save();
        }

        $this->actingAs($user)
            ->get(route('forum.index', ['search' => 'Paginasi']))
            ->assertOk()
            ->assertSee('Diskusi Paginasi 12')
            ->assertSee('Diskusi Paginasi 03')
            ->assertDontSee('Diskusi Paginasi 02')
            ->assertDontSee('Diskusi Paginasi 01')
            ->assertSee('page=2', false)
            ->assertSee('search=Paginasi', false);

        $this->actingAs($user)
            ->get(route('forum.index', ['search' => 'Paginasi', 'page' => 2]))
            ->assertOk()
            ->assertSee('Diskusi Paginasi 02')
            ->assertSee('Diskusi Paginasi 01')
            ->assertDontSee('Diskusi Paginasi 12')
            ->assertSee('page=1', false)
            ->assertSee('search=Paginasi', false);
    }

    public function test_popular_topics_are_ordered_by_messages_from_the_last_thirty_days(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);

        $popular = Discussion::factory()->create(['title' => 'Populer Tinggi Uji']);
        $this->addMessages($popular, 4, now()->subDays(2));

        $medium = Discussion::factory()->create(['title' => 'Populer Sedang Uji']);
        $this->addMessages($medium, 2, now()->subDays(5));
        $this->addMessages($medium, 3, now()->subDays(40));

        $old = Discussion::factory()->create(['title' => 'Populer Lama Uji']);
        $this->addMessages($old, 5, now()->subDays(45));

        Discussion::factory()->create(['title' => 'Tanpa Tanggapan Uji']);

        $this->actingAs($user)
            ->get(route('forum.index'))
            ->assertOk()
            ->assertViewHas('popularDiscussions', function ($popularDiscussions): bool {
                $titles = $popularDiscussions->pluck('title')->all();

                return $titles === ['Populer Tinggi Uji', 'Populer Sedang Uji']
                    && (int) $popularDiscussions->first()->recent_messages_count === 4
                    && (int) $popularDiscussions->last()->recent_messages_count === 2;
            });
    }

    public function test_forum_create_store_and_show_routes_are_registered(): void
    {
        $this->assertTrue(Route::has('forum.create'));
        $this->assertTrue(Route::has('forum.store'));
        $this->assertTrue(Route::has('forum.show'));
        $this->assertSame(url('/forum/create'), route('forum.create'));
        $this->assertSame(url('/forum'), route('forum.store'));
        $this->assertSame(url('/forum/10'), route('forum.show', 10));
    }

    public function test_guest_cannot_access_forum_create_store_or_detail(): void
    {
        $discussion = Discussion::factory()->create();

        $this->get(route('forum.create'))
            ->assertRedirect(route('auth.login'));

        $this->post(route('forum.store'), [
            'title' => 'Topik Tamu',
            'category' => 'Umum',
            'description' => 'Topik yang tidak boleh dibuat oleh tamu.',
        ])->assertRedirect(route('auth.login'));

        $this->get(route('forum.show', $discussion))
            ->assertRedirect(route('auth.login'));

        $this->assertDatabaseMissing('discussions', ['title' => 'Topik Tamu']);
    }

    public function test_user_without_forum_create_permission_cannot_create_discussion(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);

        $this->actingAs($user)
            ->get(route('forum.create'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('forum.store'), [
                'title' => 'Topik Tanpa Izin',
                'category' => 'Umum',
                'description' => 'Topik yang tidak boleh dibuat tanpa izin.',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('discussions', ['title' => 'Topik Tanpa Izin']);
    }

    public function test_user_without_forum_view_permission_cannot_view_discussion_detail(): void
    {
        $user = $this->createUserWithPermissions(['forum.create']);
        $discussion = Discussion::factory()->create();

        $this->actingAs($user)
            ->get(route('forum.show', $discussion))
            ->assertForbidden();
    }

    public function test_user_with_forum_create_permission_can_open_create_form(): void
    {
        $user = $this->createUserWithPermissions(['forum.view', 'forum.create']);
        Discussion::factory()->create(['category' => 'Akademik']);

        $this->actingAs($user)
            ->get(route('forum.create'))
            ->assertOk()
            ->assertSee('Buat Topik Diskusi')
            ->assertSee('name="title"', false)
            ->assertSee('name="category"', false)
            ->assertSee('name="description"', false)
            ->assertSee('Akademik')
            ->assertSee('action="'.route('forum.store').'"', false);
    }

    public function test_user_can_create_discussion(): void
    {
        $user = $this->createUserWithPermissions(
            ['forum.view', 'forum.create'],
            ['name' => 'Pembuat Topik Uji']
        );
        $otherUser = User::factory()->create();

        $response = $this->actingAs($user)->post(route('forum.store'), [
            'title' => '  Topik Baru Uji  ',
            'category' => '  Akademik  ',
            'description' => '  Deskripsi topik baru untuk pengujian.  ',
            'user_id' => $otherUser->id,
            'status' => 'closed',
        ]);

        $discussion = Discussion::query()
            ->where('title', 'Topik Baru Uji')
            ->firstOrFail();

        $response
            ->assertRedirect(route('forum.show', $discussion))
            ->assertSessionHas('status', 'Topik diskusi berhasil dibuat.');

        $this->assertDatabaseHas('discussions', [
            'id' => $discussion->id,
            'user_id' => $user->id,
            'title' => 'Topik Baru Uji',
            'category' => 'Akademik',
            'description' => 'Deskripsi topik baru untuk pengujian.',
            'status' => 'open',
        ]);

        $this->actingAs($user)
            ->get(route('forum.show', $discussion))
            ->assertOk()
            ->assertSee('Topik Baru Uji')
            ->assertSee('Deskripsi topik baru untuk pengujian.')
            ->assertSee('Pembuat Topik Uji')
            ->assertSee('Topik diskusi berhasil dibuat.');
    }

    public function test_store_validates_required_fields(): void
    {
        $user = $this->createUserWithPermissions(['forum.view', 'forum.create']);

        $this->actingAs($user)
            ->from(route('forum.create'))
            ->post(route('forum.store'), [])
            ->assertRedirect(route('forum.create'))
            ->assertSessionHasErrors([
                'title' => 'Judul topik wajib diisi.',
                'category' => 'Kategori topik wajib diisi.',
                'description' => 'Deskripsi topik wajib diisi.',
            ]);

        $this->assertDatabaseCount('discussions', 0);
    }

    public function test_store_validates_field_lengths(): void
    {
        $user = $this->createUserWithPermissions(['forum.view', 'forum.create']);

        $this->actingAs($user)
            ->from(route('forum.create'))
            ->post(route('forum.store'), [
                'title' => str_repeat('a', 256),
                'category' => str_repeat('b', 51),
                'description' => str_repeat('c', 5001),
            ])
            ->assertRedirect(route('forum.create'))
            ->assertSessionHasErrors(['title', 'category', 'description']);

        $this->assertDatabaseCount('discussions', 0);
    }

    public function test_discussion_detail_displays_description_and_messages(): void
    {
        $viewer = $this->createUserWithPermissions(['forum.view'], ['name' => 'Pembaca Detail Uji']);
        $author = User::factory()->create(['name' => 'Penulis Detail Uji']);
        $replier = User::factory()->create(['name' => 'Penanggap Detail Uji']);

        $discussion = Discussion::factory()->create([
            'user_id' => $author->id,
            'title' => 'Diskusi Detail Uji',
            'description' => 'Deskripsi lengkap topik detail.',
            'category' => 'Akademik',
            'status' => 'open',
        ]);

        $firstMessage = Message::factory()->create([
            'discussion_id' => $discussion->id,
            'user_id' => $replier->id,
            'body' => 'Tanggapan pertama uji.',
        ]);
        $firstMessage->forceFill(['created_at' => now()->subHour()])->save();

        $secondMessage = Message::factory()->create([
            'discussion_id' => $discussion->id,
            'user_id' => $author->id,
            'body' => 'Tanggapan kedua uji.',
        ]);
        $secondMessage->forceFill(['created_at' => now()->subMinutes(30)])->save();

        $this->actingAs($viewer)
            ->get(route('forum.show', $discussion))
            ->assertOk()
            ->assertSee('Diskusi Detail Uji')
            ->assertSee('Deskripsi lengkap topik detail.')
            ->assertSee('Penulis Detail Uji')
            ->assertSee('Penanggap Detail Uji')
            ->assertSee('Akademik')
            ->assertSee('Terbuka')
            ->assertSee('2 tanggapan')
            ->assertSeeInOrder(['Tanggapan pertama uji.', 'Tanggapan kedua uji.']);
    }

    public function test_discussion_detail_displays_closed_status_and_empty_state(): void
    {
        $viewer = $this->createUserWithPermissions(['forum.view']);

        $discussion = Discussion::factory()->create([
            'title' => 'Diskusi Tertutup Uji',
            'description' => 'Topik ini sudah selesai dibahas.',
            'status' => 'closed',
        ]);

        $this->actingAs($viewer)
            ->get(route('forum.show', $discussion))
            ->assertOk()
            ->assertSee('Diskusi Tertutup Uji')
            ->assertSee('Ditutup')
            ->assertSee('Topik ini telah ditutup.')
            ->assertSee('Belum ada tanggapan pada topik ini.');
    }

    public function test_discussion_detail_escapes_user_generated_content(): void
    {
        $viewer = $this->createUserWithPermissions(['forum.view']);
        $author = User::factory()->create(['name' => 'Penulis Aman']);

        $discussion = Discussion::factory()->create([
            'user_id' => $author->id,
            'title' => '<script>alert("judul")</script>',
            'description' => '<b>Deskripsi aman</b>',
        ]);

        Message::factory()->create([
            'discussion_id' => $discussion->id,
            'user_id' => $author->id,
            'body' => '<img src=x onerror=alert("pesan")>',
        ]);

        $this->actingAs($viewer)
            ->get(route('forum.show', $discussion))
            ->assertOk()
            ->assertDontSee('<script>alert("judul")</script>', false)
            ->assertDontSee('<b>Deskripsi aman</b>', false)
            ->assertDontSee('<img src=x onerror=alert("pesan")>', false)
            ->assertSee('&lt;script&gt;alert(&quot;judul&quot;)&lt;/script&gt;', false)
            ->assertSee('&lt;b&gt;Deskripsi aman&lt;/b&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(&quot;pesan&quot;)&gt;', false);
    }

    public function test_discussion_detail_returns_not_found_for_unknown_id(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);

        $this->actingAs($user)
            ->get(route('forum.show', 999999))
            ->assertNotFound();
    }

    public function test_forum_index_links_to_create_and_detail_for_authorized_users(): void
    {
        $user = $this->createUserWithPermissions(['forum.view', 'forum.create']);
        $discussion = Discussion::factory()->create(['title' => 'Topik Tautan Uji']);

        $this->actingAs($user)
            ->get(route('forum.index'))
            ->assertOk()
            ->assertSee(route('forum.create'))
            ->assertSee(route('forum.show', $discussion));
    }

    /**
     * Add messages to a discussion with a specific creation time.
     */
    private function addMessages(Discussion $discussion, int $count, Carbon $createdAt): void
    {
        Message::factory()
            ->count($count)
            ->create([
                'discussion_id' => $discussion->id,
                'user_id' => $discussion->user_id,
            ])
            ->each(function (Message $message) use ($createdAt): void {
                $message->forceFill(['created_at' => $createdAt])->save();
            });
    }
}
