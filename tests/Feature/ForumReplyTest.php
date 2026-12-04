<?php

namespace Tests\Feature;

use App\Models\Discussion;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class ForumReplyTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    public function test_reply_and_close_routes_are_registered(): void
    {
        $this->assertTrue(Route::has('forum.messages.store'));
        $this->assertTrue(Route::has('forum.close'));
        $this->assertSame(url('/forum/10/messages'), route('forum.messages.store', 10));
        $this->assertSame(url('/forum/10/close'), route('forum.close', 10));
    }

    public function test_guest_cannot_reply_or_close_discussion(): void
    {
        $discussion = Discussion::factory()->create();

        $this->post(route('forum.messages.store', $discussion), [
            'body' => 'Balasan dari tamu.',
        ])->assertRedirect(route('auth.login'));

        $this->patch(route('forum.close', $discussion))
            ->assertRedirect(route('auth.login'));

        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseHas('discussions', [
            'id' => $discussion->id,
            'status' => 'open',
        ]);
    }

    public function test_user_without_reply_permission_cannot_reply(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);
        $discussion = Discussion::factory()->create();

        $this->actingAs($user)
            ->post(route('forum.messages.store', $discussion), [
                'body' => 'Balasan tanpa izin.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_user_without_close_permission_cannot_close_discussion(): void
    {
        $user = $this->createUserWithPermissions(['forum.view', 'forum.reply']);
        $discussion = Discussion::factory()->create();

        $this->actingAs($user)
            ->patch(route('forum.close', $discussion))
            ->assertForbidden();

        $this->assertDatabaseHas('discussions', [
            'id' => $discussion->id,
            'status' => 'open',
        ]);
    }

    public function test_user_with_reply_permission_can_reply_to_open_discussion(): void
    {
        $user = $this->createUserWithPermissions(
            ['forum.view', 'forum.reply'],
            ['name' => 'Penanggap Uji']
        );
        $discussion = Discussion::factory()->create(['status' => 'open']);

        $response = $this->actingAs($user)->post(
            route('forum.messages.store', $discussion),
            ['body' => '  Tanggapan baru untuk pengujian.  ']
        );

        $message = Message::query()->firstOrFail();

        $response
            ->assertRedirect(route('forum.show', $discussion))
            ->assertSessionHas('status', 'Balasan berhasil dikirim.');

        $this->assertDatabaseHas('messages', [
            'id' => $message->id,
            'discussion_id' => $discussion->id,
            'user_id' => $user->id,
            'body' => 'Tanggapan baru untuk pengujian.',
        ]);

        $this->actingAs($user)
            ->get(route('forum.show', $discussion))
            ->assertOk()
            ->assertSee('Tanggapan baru untuk pengujian.')
            ->assertSee('Penanggap Uji');
    }

    public function test_reply_requires_a_body(): void
    {
        $user = $this->createUserWithPermissions(['forum.view', 'forum.reply']);
        $discussion = Discussion::factory()->create();

        $this->actingAs($user)
            ->from(route('forum.show', $discussion))
            ->post(route('forum.messages.store', $discussion), ['body' => '   '])
            ->assertRedirect(route('forum.show', $discussion))
            ->assertSessionHasErrors([
                'body' => 'Isi tanggapan wajib diisi.',
            ]);

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_reply_body_has_a_maximum_length(): void
    {
        $user = $this->createUserWithPermissions(['forum.view', 'forum.reply']);
        $discussion = Discussion::factory()->create();

        $this->actingAs($user)
            ->from(route('forum.show', $discussion))
            ->post(route('forum.messages.store', $discussion), [
                'body' => str_repeat('a', 5001),
            ])
            ->assertRedirect(route('forum.show', $discussion))
            ->assertSessionHasErrors(['body']);

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_closed_discussion_rejects_new_reply(): void
    {
        $user = $this->createUserWithPermissions(['forum.view', 'forum.reply']);
        $discussion = Discussion::factory()->closed()->create();

        $this->actingAs($user)
            ->post(route('forum.messages.store', $discussion), [
                'body' => 'Balasan pada topik tertutup.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_user_with_close_permission_can_close_discussion(): void
    {
        $user = $this->createUserWithPermissions([
            'forum.view',
            'forum.reply',
            'forum.close',
        ]);
        $discussion = Discussion::factory()->create(['status' => 'open']);

        $this->actingAs($user)
            ->patch(route('forum.close', $discussion))
            ->assertRedirect(route('forum.show', $discussion))
            ->assertSessionHas('status', 'Topik diskusi berhasil ditutup.');

        $this->assertDatabaseHas('discussions', [
            'id' => $discussion->id,
            'status' => 'closed',
        ]);

        $this->actingAs($user)
            ->get(route('forum.show', $discussion))
            ->assertOk()
            ->assertSee('Ditutup')
            ->assertSee('Topik ini telah ditutup.')
            ->assertDontSee('Kirim Tanggapan')
            ->assertDontSee('Tutup Topik');
    }

    public function test_authorized_user_sees_reply_form_and_close_button(): void
    {
        $user = $this->createUserWithPermissions([
            'forum.view',
            'forum.reply',
            'forum.close',
        ]);
        $discussion = Discussion::factory()->create(['status' => 'open']);

        $this->actingAs($user)
            ->get(route('forum.show', $discussion))
            ->assertOk()
            ->assertSee('name="body"', false)
            ->assertSee('Kirim Tanggapan')
            ->assertSee(route('forum.messages.store', $discussion))
            ->assertSee('Tutup Topik')
            ->assertSee(route('forum.close', $discussion));
    }

    public function test_viewer_without_reply_or_close_permission_does_not_see_actions(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);
        $discussion = Discussion::factory()->create(['status' => 'open']);

        $this->actingAs($user)
            ->get(route('forum.show', $discussion))
            ->assertOk()
            ->assertDontSee('Kirim Tanggapan')
            ->assertDontSee('Tutup Topik')
            ->assertSee('Anda tidak memiliki izin untuk menanggapi topik ini.');
    }
}
