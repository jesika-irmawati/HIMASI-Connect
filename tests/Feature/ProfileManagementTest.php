<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class ProfileManagementTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    /**
     * Permissions used by the profile module.
     *
     * @var array<int, string>
     */
    private const PROFILE_PERMISSIONS = [
        'profile.view',
        'profile.update',
        'profile.change-password',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    /**
     * Create a user with the given profile permissions.
     *
     * @param  array<int, string>  $permissions
     * @param  array<string, mixed>  $attributes
     */
    private function makeUser(
        array $permissions = self::PROFILE_PERMISSIONS,
        array $attributes = [],
        string $roleName = 'Anggota Profil'
    ): User {
        return $this->createUserWithPermissions($permissions, $attributes, $roleName);
    }

    public function test_profile_routes_are_registered(): void
    {
        foreach (['profile.edit', 'profile.update', 'profile.password.update'] as $routeName) {
            $this->assertTrue(Route::has($routeName), "Route {$routeName} tidak terdaftar.");
        }

        $this->assertSame(url('/profile'), route('profile.edit'));
        $this->assertSame(url('/profile'), route('profile.update'));
        $this->assertSame(url('/profile/password'), route('profile.password.update'));
    }

    public function test_guest_is_redirected_from_profile_routes(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('auth.login'));

        $this->patch(route('profile.update'), [
            'name' => 'Tamu',
            'email' => 'tamu@example.test',
        ])->assertRedirect(route('auth.login'));

        $this->patch(route('profile.password.update'), [
            'current_password' => 'password',
            'password' => 'SandiBaru123!',
            'password_confirmation' => 'SandiBaru123!',
        ])->assertRedirect(route('auth.login'));
    }

    public function test_inactive_user_is_logged_out_from_profile_page(): void
    {
        $user = $this->makeUser();
        $user->update(['is_active' => false]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.inactive'));

        $this->assertGuest();
    }

    public function test_user_without_profile_permissions_is_forbidden(): void
    {
        $user = $this->makeUser([], [], 'Tanpa Izin Profil');
        $originalName = $user->name;
        $originalPassword = $user->password;

        $this->actingAs($user)->get(route('profile.edit'))->assertForbidden();

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Nama Tidak Boleh Berubah',
                'email' => $user->email,
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'SandiBaru123!',
                'password_confirmation' => 'SandiBaru123!',
            ])
            ->assertForbidden();

        $user->refresh();

        $this->assertSame($originalName, $user->name);
        $this->assertSame($originalPassword, $user->password);
    }

    public function test_profile_permissions_are_enforced_independently(): void
    {
        $viewer = $this->makeUser(['profile.view'], [], 'Pemantau Profil');

        $this->actingAs($viewer)->get(route('profile.edit'))->assertOk();

        $this->actingAs($viewer)
            ->patch(route('profile.update'), [
                'name' => $viewer->name,
                'email' => $viewer->email,
            ])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->patch(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'SandiBaru123!',
                'password_confirmation' => 'SandiBaru123!',
            ])
            ->assertForbidden();

        $editor = $this->makeUser(
            ['profile.view', 'profile.update'],
            [],
            'Editor Profil'
        );

        $this->actingAs($editor)
            ->patch(route('profile.update'), [
                'name' => 'Nama Editor Baru',
                'email' => $editor->email,
            ])
            ->assertRedirect(route('profile.edit'));

        $this->actingAs($editor)
            ->patch(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'SandiBaru123!',
                'password_confirmation' => 'SandiBaru123!',
            ])
            ->assertForbidden();

        $passwordUser = $this->makeUser(
            ['profile.view', 'profile.change-password'],
            [],
            'Pengubah Sandi Profil'
        );

        $this->actingAs($passwordUser)
            ->patch(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'SandiBaru123!',
                'password_confirmation' => 'SandiBaru123!',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->actingAs($passwordUser)
            ->patch(route('profile.update'), [
                'name' => 'Nama Tidak Boleh Berubah',
                'email' => $passwordUser->email,
            ])
            ->assertForbidden();
    }

    public function test_profile_page_displays_own_information_and_forms(): void
    {
        Storage::disk('public')->put('profiles/foto-profil.jpg', 'foto');

        $user = $this->makeUser(self::PROFILE_PERMISSIONS, [
            'name' => 'Siti Aminah',
            'email' => 'siti.aminah@example.test',
            'nim' => '2026123456',
            'no_hp' => '081234567890',
            'prodi' => 'Sistem Informasi',
            'foto' => 'profiles/foto-profil.jpg',
            'position' => 'Sekretaris',
        ], 'Pengurus Profil');

        $other = User::factory()->create([
            'name' => 'Pengguna Lain',
            'email' => 'pengguna.lain@example.test',
        ]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('siti.aminah@example.test')
            ->assertSee('2026123456')
            ->assertSee('081234567890')
            ->assertSee('Sistem Informasi')
            ->assertSee('Sekretaris')
            ->assertSee('Pengurus Profil')
            ->assertSee('Edit Profil')
            ->assertSee('Ubah Kata Sandi')
            ->assertSee(route('profile.update'), false)
            ->assertSee(route('profile.password.update'), false)
            ->assertSee(Storage::disk('public')->url('profiles/foto-profil.jpg'), false)
            ->assertDontSee('pengguna.lain@example.test')
            ->assertViewHas('user', fn (User $viewUser): bool => $viewUser->is($user));
    }

    public function test_user_can_update_own_profile_and_privileged_fields_are_ignored(): void
    {
        $otherRole = Role::create([
            'name' => 'Peran Lain',
            'description' => 'Peran lain pengujian.',
            'is_system' => false,
        ]);

        $user = $this->makeUser(self::PROFILE_PERMISSIONS, [
            'position' => 'Anggota Divisi',
            'is_active' => true,
        ], 'Anggota Dengan Peran');

        $originalRoleId = $user->role_id;
        $originalPassword = $user->password;

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => '  Nama Baru  ',
                'email' => '  BARU@EXAMPLE.TEST ',
                'nim' => ' 20269999 ',
                'no_hp' => ' 081298765432 ',
                'prodi' => ' Teknik Informatika ',
                'role_id' => $otherRole->id,
                'position' => 'Ketua',
                'is_active' => false,
                'password' => 'password-baru',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Profil berhasil diperbarui.');

        $user->refresh();

        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('baru@example.test', $user->email);
        $this->assertSame('20269999', $user->nim);
        $this->assertSame('081298765432', $user->no_hp);
        $this->assertSame('Teknik Informatika', $user->prodi);
        $this->assertSame($originalRoleId, $user->role_id);
        $this->assertSame('Anggota Divisi', $user->position);
        $this->assertTrue($user->is_active);
        $this->assertSame($originalPassword, $user->password);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_profile_update_validates_unique_email_and_nim(): void
    {
        User::factory()->create([
            'email' => 'sudah-dipakai@example.test',
            'nim' => '20260001',
        ]);

        $user = $this->makeUser();

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => 'sudah-dipakai@example.test',
                'nim' => '20260001',
            ])
            ->assertSessionHasErrors(['email', 'nim']);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => 'bukan-email',
            ])
            ->assertSessionHasErrors('email');

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => '',
                'email' => $user->email,
            ])
            ->assertSessionHasErrors('name');

        $this->assertSame($user->email, $user->fresh()->email);
    }

    public function test_profile_update_allows_keeping_own_email_and_nim(): void
    {
        $user = $this->makeUser(self::PROFILE_PERMISSIONS, [
            'email' => 'milik-sendiri@example.test',
            'nim' => '20265555',
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Nama Setelah Edit',
                'email' => 'milik-sendiri@example.test',
                'nim' => '20265555',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Setelah Edit', $user->fresh()->name);
    }

    public function test_profile_photo_can_be_uploaded_and_replaced(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'photo' => UploadedFile::fake()->image('avatar.jpg', 400, 400),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $oldPhoto = $user->foto;

        $this->assertNotNull($oldPhoto);
        $this->assertStringStartsWith('profiles/', $oldPhoto);
        Storage::disk('public')->assertExists($oldPhoto);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'photo' => UploadedFile::fake()->image('avatar-baru.png', 500, 500),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertNotSame($oldPhoto, $user->foto);
        $this->assertStringStartsWith('profiles/', $user->foto);
        Storage::disk('public')->assertMissing($oldPhoto);
        Storage::disk('public')->assertExists($user->foto);
    }

    public function test_profile_photo_can_be_removed(): void
    {
        Storage::disk('public')->put('profiles/foto-lama.jpg', 'foto');

        $user = $this->makeUser(self::PROFILE_PERMISSIONS, [
            'foto' => 'profiles/foto-lama.jpg',
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'remove_photo' => '1',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertNull($user->fresh()->foto);
        Storage::disk('public')->assertMissing('profiles/foto-lama.jpg');
    }

    public function test_profile_photo_rejects_invalid_and_oversized_files(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'photo' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
            ])
            ->assertSessionHasErrors('photo');

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'photo' => UploadedFile::fake()
                    ->createWithContent('palsu.jpg', 'bukan gambar')
                    ->mimeType('image/jpeg'),
            ])
            ->assertSessionHasErrors('photo');

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'photo' => UploadedFile::fake()->image('besar.jpg')->size(3000),
            ])
            ->assertSessionHasErrors('photo');

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'photo' => UploadedFile::fake()
                    ->createWithContent('avatar.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>')
                    ->mimeType('image/svg+xml'),
            ])
            ->assertSessionHasErrors('photo');

        $this->assertNull($user->fresh()->foto);
    }

    public function test_profile_update_does_not_delete_unmanaged_photos(): void
    {
        Storage::disk('public')->put('activities/foto-lain.jpg', 'foto');

        $user = $this->makeUser(self::PROFILE_PERMISSIONS, [
            'foto' => 'activities/foto-lain.jpg',
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'photo' => UploadedFile::fake()->image('avatar.jpg', 400, 400),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists('activities/foto-lain.jpg');
        Storage::disk('public')->assertExists($user->fresh()->foto);
    }

    public function test_profile_photo_deletion_rejects_path_traversal(): void
    {
        Storage::disk('public')->put('activities/foto-terlindungi.jpg', 'foto');

        $user = $this->makeUser(self::PROFILE_PERMISSIONS, [
            'foto' => 'profiles/../activities/foto-terlindungi.jpg',
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'remove_photo' => '1',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertNull($user->fresh()->foto);
        Storage::disk('public')->assertExists('activities/foto-terlindungi.jpg');
    }

    public function test_user_can_change_password_with_current_password(): void
    {
        $user = $this->makeUser();
        $oldRememberToken = $user->remember_token;

        $this->actingAs($user)
            ->patch(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'SandiBaru123!',
                'password_confirmation' => 'SandiBaru123!',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Kata sandi berhasil diperbarui.')
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertTrue(Hash::check('SandiBaru123!', $user->password));
        $this->assertFalse(Hash::check('password', $user->password));
        $this->assertNotSame($oldRememberToken, $user->remember_token);
    }

    public function test_password_change_requires_correct_current_password(): void
    {
        $user = $this->makeUser();
        $originalPassword = $user->password;

        $this->actingAs($user)
            ->patch(route('profile.password.update'), [
                'current_password' => 'salah',
                'password' => 'SandiBaru123!',
                'password_confirmation' => 'SandiBaru123!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertSame($originalPassword, $user->fresh()->password);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_password_change_requires_confirmation_and_minimum_length(): void
    {
        $user = $this->makeUser();
        $originalPassword = $user->password;

        $this->actingAs($user)
            ->patch(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'SandiBaru123!',
                'password_confirmation' => 'Berbeda123!',
            ])
            ->assertSessionHasErrors('password');

        $this->actingAs($user)
            ->patch(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertSessionHasErrors('password');

        $this->actingAs($user)
            ->patch(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasErrors('password');

        $this->assertSame($originalPassword, $user->fresh()->password);
    }

    public function test_profile_page_hides_forms_without_update_or_password_permission(): void
    {
        $viewer = $this->makeUser(['profile.view'], [], 'Hanya Lihat Profil');

        $this->actingAs($viewer)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('tidak memiliki izin untuk mengubah profil')
            ->assertSee('tidak memiliki izin untuk mengganti kata sandi')
            ->assertDontSee('Simpan Perubahan')
            ->assertDontSee('Perbarui Kata Sandi');

        $editor = $this->makeUser(
            ['profile.view', 'profile.update'],
            [],
            'Hanya Edit Profil'
        );

        $this->actingAs($editor)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Simpan Perubahan')
            ->assertDontSee('Perbarui Kata Sandi');

        $passwordUser = $this->makeUser(
            ['profile.view', 'profile.change-password'],
            [],
            'Hanya Ubah Sandi Profil'
        );

        $this->actingAs($passwordUser)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Perbarui Kata Sandi')
            ->assertDontSee('Simpan Perubahan');
    }

    public function test_header_shows_profile_link_and_avatar_for_authorized_users(): void
    {
        Storage::disk('public')->put('profiles/foto-header.jpg', 'foto');

        $user = $this->makeUser(['profile.view'], [
            'foto' => 'profiles/foto-header.jpg',
        ], 'Pengguna Header Profil');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('profile.edit'), false)
            ->assertSee(Storage::disk('public')->url('profiles/foto-header.jpg'), false)
            ->assertSee('Profil Saya');

        $userWithoutPermission = User::factory()->create();

        $this->actingAs($userWithoutPermission)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('profile.edit'), false)
            ->assertSee('Tidak tersedia');
    }
}
