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
