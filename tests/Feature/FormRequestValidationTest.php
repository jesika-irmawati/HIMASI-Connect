<?php

namespace Tests\Feature;

use App\Models\Discussion;
use App\Models\Voting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class FormRequestValidationTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    public function test_validated_controller_actions_use_dedicated_form_requests(): void
    {
        $actions = [
            [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'store', \App\Http\Requests\Auth\LoginRequest::class],
            [\App\Http\Controllers\Auth\PasswordResetLinkController::class, 'store', \App\Http\Requests\Auth\PasswordResetLinkRequest::class],
            [\App\Http\Controllers\Auth\NewPasswordController::class, 'store', \App\Http\Requests\Auth\NewPasswordRequest::class],
            [\App\Http\Controllers\Forum\DiscussionController::class, 'store', \App\Http\Requests\Forum\StoreDiscussionRequest::class],
            [\App\Http\Controllers\Forum\MessageController::class, 'store', \App\Http\Requests\Forum\StoreMessageRequest::class],
            [\App\Http\Controllers\Voting\VotingController::class, 'store', \App\Http\Requests\Voting\StoreVotingRequest::class],
            [\App\Http\Controllers\Voting\VoteController::class, 'store', \App\Http\Requests\Voting\StoreVoteRequest::class],
            [\App\Http\Controllers\ActivityController::class, 'store', \App\Http\Requests\Activity\StoreActivityRequest::class],
            [\App\Http\Controllers\ActivityController::class, 'update', \App\Http\Requests\Activity\UpdateActivityRequest::class],
            [\App\Http\Controllers\ActivityTaskController::class, 'store', \App\Http\Requests\Activity\StoreTaskRequest::class],
            [\App\Http\Controllers\ActivityTaskController::class, 'update', \App\Http\Requests\Activity\UpdateTaskRequest::class],
            [\App\Http\Controllers\AnnouncementController::class, 'store', \App\Http\Requests\Announcement\StoreAnnouncementRequest::class],
            [\App\Http\Controllers\AnnouncementController::class, 'update', \App\Http\Requests\Announcement\UpdateAnnouncementRequest::class],
            [\App\Http\Controllers\DocumentController::class, 'store', \App\Http\Requests\Document\StoreDocumentRequest::class],
            [\App\Http\Controllers\DocumentController::class, 'update', \App\Http\Requests\Document\UpdateDocumentRequest::class],
            [\App\Http\Controllers\Admin\UserController::class, 'store', \App\Http\Requests\Admin\StoreUserRequest::class],
            [\App\Http\Controllers\Admin\UserController::class, 'update', \App\Http\Requests\Admin\UpdateUserRequest::class],
            [\App\Http\Controllers\Admin\RoleController::class, 'store', \App\Http\Requests\Admin\StoreRoleRequest::class],
            [\App\Http\Controllers\Admin\RoleController::class, 'update', \App\Http\Requests\Admin\UpdateRoleRequest::class],
            [\App\Http\Controllers\Admin\RoleController::class, 'updatePermissions', \App\Http\Requests\Admin\UpdateRolePermissionsRequest::class],
            [\App\Http\Controllers\ProfileController::class, 'update', \App\Http\Requests\Profile\UpdateProfileRequest::class],
            [\App\Http\Controllers\ProfileController::class, 'updatePassword', \App\Http\Requests\Profile\UpdatePasswordRequest::class],
        ];

        foreach ($actions as [$controller, $method, $request]) {
            $parameters = (new ReflectionMethod($controller, $method))->getParameters();

            $this->assertNotEmpty(
                $parameters,
                "{$controller}@{$method} tidak memiliki parameter request."
            );

            $this->assertSame(
                $request,
                $parameters[0]->getType()?->getName(),
                "{$controller}@{$method} tidak memakai {$request}."
            );
        }
    }

    public function test_vote_option_must_be_an_integer(): void
    {
        $voter = $this->createUserWithPermissions(['voting.view', 'voting.vote']);
        $voting = Voting::factory()->create([
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
            'status' => 'active',
        ]);

        $this->actingAs($voter)
            ->from(route('voting.show', $voting))
            ->post(route('voting.vote', $voting), [
                'voting_option_id' => 'bukan-angka',
            ])
            ->assertRedirect(route('voting.show', $voting))
            ->assertSessionHasErrors([
                'voting_option_id' => 'Pilihan jawaban tidak valid.',
            ]);

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_forum_reply_body_must_be_a_string(): void
    {
        $user = $this->createUserWithPermissions(['forum.view', 'forum.reply']);
        $discussion = Discussion::factory()->create(['status' => 'open']);

        $this->actingAs($user)
            ->from(route('forum.show', $discussion))
            ->post(route('forum.messages.store', $discussion), [
                'body' => ['bukan', 'string'],
            ])
            ->assertRedirect(route('forum.show', $discussion))
            ->assertSessionHasErrors([
                'body' => 'Isi tanggapan harus berupa teks.',
            ]);

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_password_reset_link_requires_an_email(): void
    {
        $this->from(route('auth.password.request'))
            ->post(route('auth.password.email'), [])
            ->assertRedirect(route('auth.password.request'))
            ->assertSessionHasErrors([
                'email' => __('validation.required', [
                    'attribute' => __('validation.attributes.email'),
                ]),
            ]);
    }

    public function test_new_password_requires_a_valid_email_and_matching_confirmation(): void
    {
        $this->post(route('auth.password.store'), [
            'token' => 'token-uji',
            'email' => 'bukan-email',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertSessionHasErrors([
            'email' => __('validation.email', [
                'attribute' => __('validation.attributes.email'),
            ]),
        ]);

        $this->post(route('auth.password.store'), [
            'token' => 'token-uji',
            'email' => 'anggota@himasi.test',
            'password' => 'password-baru',
            'password_confirmation' => 'password-lain',
        ])->assertSessionHasErrors([
            'password' => __('validation.confirmed', [
                'attribute' => __('validation.attributes.password'),
            ]),
        ]);
    }
}
