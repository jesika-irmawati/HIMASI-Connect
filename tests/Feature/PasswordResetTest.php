<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_forgot_password_page_can_be_rendered(): void
    {
        $this->get(route('auth.password.request'))
            ->assertOk()
            ->assertSee('Lupa kata sandi?')
            ->assertSee('Kirim Tautan Reset');
    }

    public function test_forgot_password_page_redirects_authenticated_users(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('auth.password.request'))
            ->assertRedirect('/dashboard');
    }

    public function test_reset_password_page_can_be_rendered_with_token_and_email(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $token = Password::createToken($user);

        $this->get(route('auth.password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]))
            ->assertOk()
            ->assertSee('Atur ulang kata sandi')
            ->assertSee($user->email)
            ->assertSee($token);
    }

    public function test_reset_password_page_redirects_authenticated_users(): void
    {
        $user = User::factory()->create();

        $token = Password::createToken($user);

        $this->actingAs($user)
            ->get(route('auth.password.reset', [
                'token' => $token,
                'email' => $user->email,
            ]))
            ->assertRedirect('/dashboard');
    }

    public function test_reset_link_can_be_requested_for_registered_email(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $this->from(route('auth.password.request'))
            ->post(route('auth.password.email'), [
                'email' => $user->email,
            ])
            ->assertRedirect(route('auth.password.request'))
            ->assertSessionHas('status', __('passwords.sent'));

        Notification::assertSentTo($user, ResetPassword::class);

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $user->email,
        ]);
    }

    public function test_forgot_password_page_displays_success_message(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $this->from(route('auth.password.request'))
            ->followingRedirects()
            ->post(route('auth.password.email'), [
                'email' => $user->email,
            ])
            ->assertOk()
            ->assertSee(__('passwords.sent'));
    }

    public function test_reset_link_request_normalizes_email(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $this->post(route('auth.password.email'), [
            'email' => '  ANGGOTA@HIMASI.TEST  ',
        ])->assertSessionHas('status', __('passwords.sent'));

        Notification::assertSentTo($user, ResetPassword::class);

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $user->email,
        ]);
    }

    public function test_reset_link_request_fails_for_unknown_email(): void
    {
        Notification::fake();

        $this->from(route('auth.password.request'))
            ->post(route('auth.password.email'), [
                'email' => 'tidak-ada@himasi.test',
            ])
            ->assertRedirect(route('auth.password.request'))
            ->assertSessionHasErrors(['email' => __('passwords.user')]);

        Notification::assertNothingSent();
    }

    public function test_reset_link_request_validates_email_format(): void
    {
        Notification::fake();

        $this->post(route('auth.password.email'), [
            'email' => 'bukan-email',
        ])->assertSessionHasErrors('email');

        $this->assertSame(
            __('validation.email', ['attribute' => __('validation.attributes.email')]),
            session('errors')->first('email')
        );

        Notification::assertNothingSent();
    }

    public function test_reset_link_request_is_throttled(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $this->post(route('auth.password.email'), [
            'email' => $user->email,
        ])->assertSessionHas('status', __('passwords.sent'));

        $this->from(route('auth.password.request'))
            ->post(route('auth.password.email'), [
                'email' => $user->email,
            ])
            ->assertSessionHasErrors(['email' => __('passwords.throttled')]);

        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
            'password' => Hash::make('password-lama'),
            'remember_token' => 'token-lama',
        ]);

        $token = Password::createToken($user);

        $this->post(route('auth.password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('status', __('passwords.reset'));

        $user->refresh();

        $this->assertTrue(Hash::check('password-baru', $user->password));
        $this->assertFalse(Hash::check('password-lama', $user->password));
        $this->assertNotSame('token-lama', $user->remember_token);
        $this->assertGuest();
    }

    public function test_password_can_be_reset_with_normalized_email(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $token = Password::createToken($user);

        $this->post(route('auth.password.store'), [
            'token' => $token,
            'email' => '  ANGGOTA@HIMASI.TEST  ',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertRedirect(route('auth.login'));

        $this->assertTrue(Hash::check('password-baru', $user->fresh()->password));
    }

    public function test_password_reset_token_cannot_be_reused(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $token = Password::createToken($user);

        $payload = [
            'token' => $token,
            'email' => $user->email,
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ];

        $this->post(route('auth.password.store'), $payload)
            ->assertRedirect(route('auth.login'));

        $this->from(route('auth.password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]))
            ->post(route('auth.password.store'), $payload)
            ->assertSessionHasErrors(['email' => __('passwords.token')]);
    }

    public function test_password_reset_requires_a_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $originalPassword = $user->password;

        $this->from(route('auth.password.reset', [
            'token' => 'token-salah',
            'email' => $user->email,
        ]))
            ->post(route('auth.password.store'), [
                'token' => 'token-salah',
                'email' => $user->email,
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertSessionHasErrors(['email' => __('passwords.token')]);

        $this->assertSame($originalPassword, $user->fresh()->password);
    }

    public function test_password_reset_token_expires_after_sixty_minutes(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $token = Password::createToken($user);

        Carbon::setTestNow(now()->addMinutes(61));

        $this->from(route('auth.password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]))
            ->post(route('auth.password.store'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertSessionHasErrors(['email' => __('passwords.token')]);

        $this->assertFalse(Hash::check('password-baru', $user->fresh()->password));
    }

    public function test_password_reset_fails_for_unknown_email(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $token = Password::createToken($user);

        $this->post(route('auth.password.store'), [
            'token' => $token,
            'email' => 'tidak-ada@himasi.test',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertSessionHasErrors(['email' => __('passwords.user')]);
    }

    public function test_password_reset_requires_token_email_and_password(): void
    {
        $this->post(route('auth.password.store'), [])
            ->assertSessionHasErrors(['token', 'email', 'password']);
    }

    public function test_password_reset_requires_matching_confirmation(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $token = Password::createToken($user);

        $this->post(route('auth.password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'password-baru',
            'password_confirmation' => 'password-lain',
        ])->assertSessionHasErrors('password');

        $this->assertSame(
            __('validation.confirmed', ['attribute' => __('validation.attributes.password')]),
            session('errors')->first('password')
        );
    }

    public function test_password_reset_requires_at_least_eight_characters(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $token = Password::createToken($user);

        $this->post(route('auth.password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'pendek7',
            'password_confirmation' => 'pendek7',
        ])->assertSessionHasErrors('password');

        $this->assertSame(
            __('validation.min.string', [
                'attribute' => __('validation.attributes.password'),
                'min' => 8,
            ]),
            session('errors')->first('password')
        );
    }

    public function test_reset_password_notification_uses_expected_url_and_indonesian_copy(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $notification = new ResetPassword('token-uji');
        $mail = $notification->toMail($user);

        $this->assertSame(
            route('auth.password.reset', [
                'token' => 'token-uji',
                'email' => $user->email,
            ]),
            $mail->actionUrl
        );
        $this->assertSame(__('Reset Password Notification'), $mail->subject);
        $this->assertSame(__('Reset Password'), $mail->actionText);
        $this->assertStringContainsString('kedaluwarsa', implode(' ', $mail->outroLines));
    }

    public function test_login_page_links_to_forgot_password_page(): void
    {
        $this->get(route('auth.login'))
            ->assertOk()
            ->assertSee(route('auth.password.request'));
    }

    public function test_login_page_displays_password_reset_success_message(): void
    {
        $this->withSession(['status' => __('passwords.reset')])
            ->get(route('auth.login'))
            ->assertOk()
            ->assertSee(__('passwords.reset'));
    }

    public function test_password_reset_routes_are_registered_with_expected_names(): void
    {
        $this->assertTrue(Route::has('auth.password.request'));
        $this->assertTrue(Route::has('auth.password.email'));
        $this->assertTrue(Route::has('auth.password.reset'));
        $this->assertTrue(Route::has('auth.password.store'));
    }
}
