<?php

namespace Tests\Feature;

use App\Models\Discussion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class ForumUiTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    public function test_forum_index_and_detail_render_in_english(): void
    {
        $user = $this->createUserWithPermissions(['forum.view'], [], 'Anggota');
        $discussion = Discussion::factory()->create(['title' => 'Topik Bahasa Uji']);

        $this->withSession(['locale' => 'en'])
            ->actingAs($user)
            ->get(route('forum.index'))
            ->assertOk()
            ->assertSee('HIMASI Discussion Forum')
            ->assertSee('Topic List')
            ->assertSee('Popular Topics')
            ->assertSee('Forum Guide')
            ->assertDontSee('Panduan Forum');

        $this->withSession(['locale' => 'en'])
            ->actingAs($user)
            ->get(route('forum.show', $discussion))
            ->assertOk()
            ->assertSee('Topic Information')
            ->assertSee('Replies')
            ->assertSee('Discussion Guide')
            ->assertDontSee('Panduan Diskusi');
    }

    public function test_forum_empty_states_use_the_reusable_component(): void
    {
        $user = $this->createUserWithPermissions(['forum.view'], [], 'Anggota');

        $this->actingAs($user)
            ->get(route('forum.index'))
            ->assertOk()
            ->assertSee('Tidak ada topik diskusi yang ditemukan.')
            ->assertSee('Belum ada topik populer dalam 30 hari terakhir.')
            ->assertSee('text-center py-4 py-5', false)
            ->assertSee('bi-chat-square-text', false);

        $discussion = Discussion::factory()->create();

        $this->actingAs($user)
            ->get(route('forum.show', $discussion))
            ->assertOk()
            ->assertSee('Belum ada tanggapan pada topik ini.')
            ->assertSee('text-center py-4 py-5', false);
    }

    public function test_close_topic_uses_a_confirmation_modal_with_patch_method(): void
    {
        $user = $this->createUserWithPermissions(
            ['forum.view', 'forum.close'],
            [],
            'Pengurus'
        );
        $discussion = Discussion::factory()->create(['status' => 'open']);

        $this->actingAs($user)
            ->get(route('forum.show', $discussion))
            ->assertOk()
            ->assertSee('id="close-discussion-'.$discussion->id.'"', false)
            ->assertSee('data-bs-toggle="modal"', false)
            ->assertSee('data-bs-target="#close-discussion-'.$discussion->id.'"', false)
            ->assertSee('Tutup topik ini sekarang?')
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee(route('forum.close', $discussion), false);
    }

    public function test_close_confirmation_is_not_rendered_without_permission(): void
    {
        $user = $this->createUserWithPermissions(['forum.view'], [], 'Anggota');
        $discussion = Discussion::factory()->create(['status' => 'open']);

        $this->actingAs($user)
            ->get(route('forum.show', $discussion))
            ->assertOk()
            ->assertDontSee('close-discussion-'.$discussion->id, false)
            ->assertDontSee(route('forum.close', $discussion), false);
    }

    public function test_topic_creator_uses_initial_avatar_instead_of_profile_photo(): void
    {
        $creator = User::factory()->create([
            'name' => 'Zaki Pembuat',
            'foto' => 'profiles/zaki.jpg',
        ]);
        $discussion = Discussion::factory()->create(['user_id' => $creator->id]);

        $viewer = $this->createUserWithPermissions(
            ['forum.view'],
            ['name' => 'Viewer Forum'],
            'Anggota'
        );

        $index = (string) $this->actingAs($viewer)
            ->get(route('forum.index'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/avatar-initial[^>]*>\s*Z\s*</', $index);
        $this->assertStringNotContainsString('profiles/zaki.jpg', $index);

        $show = (string) $this->actingAs($viewer)
            ->get(route('forum.show', $discussion))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/avatar-initial[^>]*>\s*Z\s*</', $show);
        $this->assertStringNotContainsString('profiles/zaki.jpg', $show);
    }

    public function test_forum_markup_and_css_support_light_and_dark_modes(): void
    {
        $user = $this->createUserWithPermissions(['forum.view'], [], 'Anggota');

        $this->actingAs($user)
            ->get(route('forum.index'))
            ->assertOk()
            ->assertSee('data-bs-theme="light"', false)
            ->assertSee("localStorage.getItem('himasi-theme')", false);

        $css = (string) file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('html[data-bs-theme="dark"] .card-footer.bg-white', $css);
        $this->assertStringContainsString('html[data-bs-theme="dark"] .alert-light', $css);
    }
}
