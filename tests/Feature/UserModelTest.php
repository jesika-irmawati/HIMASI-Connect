<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use ReflectionMethod;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_profile_attributes_are_mass_assignable_and_cast(): void
    {
        $role = $this->createRole('Anggota');

        $user = $this->createUser([
            'nim' => '2021000099',
            'no_hp' => '081200000099',
            'prodi' => 'Sistem Informasi',
            'foto' => 'foto/pengguna-uji.jpg',
            'role_id' => $role->id,
            'position' => 'Staf Divisi',
            'is_active' => false,
            'last_login_at' => '2026-12-02 08:30:00',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'nim' => '2021000099',
            'no_hp' => '081200000099',
            'prodi' => 'Sistem Informasi',
            'foto' => 'foto/pengguna-uji.jpg',
            'role_id' => $role->id,
            'position' => 'Staf Divisi',
        ]);
        $this->assertSame(0, (int) DB::table('users')->where('id', $user->id)->value('is_active'));
        $this->assertFalse($user->is_active);
        $this->assertFalse($user->isActive());
        $this->assertInstanceOf(Carbon::class, $user->last_login_at);
        $this->assertSame('2026-12-02 08:30:00', $user->last_login_at->format('Y-m-d H:i:s'));
    }

    public function test_user_is_active_by_default(): void
    {
        $user = $this->createUser();

        $this->assertTrue($user->is_active);
        $this->assertTrue($user->isActive());
        $this->assertSame(1, (int) DB::table('users')->where('id', $user->id)->value('is_active'));
    }

    public function test_user_belongs_to_role_and_checks_permissions_from_pivot(): void
    {
        $role = $this->createRole('Pengurus');
        $role->permissions()->attach([
            $this->createPermission('forum.view', 'Forum')->id,
            $this->createPermission('voting.vote', 'Voting')->id,
        ]);

        $user = $this->createUser(['role_id' => $role->id]);

        $this->assertTrue($user->role->is($role));
        $this->assertTrue($user->hasPermission('forum.view'));
        $this->assertTrue($user->hasPermission('voting.vote'));
        $this->assertFalse($user->hasPermission('voting.create'));
        $this->assertFalse($user->hasPermission('permission.tidak-ada'));
    }

    public function test_user_without_role_has_no_permissions_and_is_not_super_user(): void
    {
        $user = $this->createUser();

        $this->assertNull($user->role);
        $this->assertFalse($user->hasPermission('forum.view'));
        $this->assertFalse($user->isSuperUser());
    }

    public function test_super_user_does_not_get_automatic_permission_bypass(): void
    {
        $role = $this->createRole('Super User');
        $role->permissions()->attach($this->createPermission('user.view', 'Pengguna')->id);

        $user = $this->createUser(['role_id' => $role->id]);

        $this->assertTrue($user->isSuperUser());
        $this->assertTrue($user->hasPermission('user.view'));
        $this->assertFalse($user->hasPermission('voting.vote'));
        $this->assertFalse($user->hasPermission('voting.create'));
    }

    public function test_is_super_user_is_false_for_other_roles(): void
    {
        $role = $this->createRole('Pembina');
        $user = $this->createUser(['role_id' => $role->id]);

        $this->assertFalse($user->isSuperUser());
    }

    public function test_role_permission_seeder_matches_user_permission_helpers(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(UserSeeder::class);

        $superUser = User::where('email', 'superuser@himasi.com')->firstOrFail();
        $pengurus = User::where('email', 'sebaro134@gmail.com')->firstOrFail();
        $anggota = User::where('email', 'julian.berlin@himasi.com')->firstOrFail();
        $pembina = User::where('email', 'gumilangmegasari@gmail.com')->firstOrFail();

        $this->assertTrue($superUser->isSuperUser());
        $this->assertTrue($superUser->hasPermission('user.view'));
        $this->assertTrue($superUser->hasPermission('role.assign-permission'));
        $this->assertFalse($superUser->hasPermission('voting.vote'));
        $this->assertFalse($superUser->hasPermission('voting.create'));

        $this->assertFalse($pengurus->isSuperUser());
        $this->assertTrue($pengurus->hasPermission('voting.vote'));
        $this->assertTrue($pengurus->hasPermission('voting.close'));

        $this->assertTrue($anggota->hasPermission('voting.vote'));
        $this->assertFalse($anggota->hasPermission('voting.create'));

        $this->assertTrue($pembina->hasPermission('voting.result'));
        $this->assertFalse($pembina->hasPermission('voting.vote'));
        $this->assertTrue($pembina->isActive());
    }

    public function test_user_declares_domain_relationships(): void
    {
        $relations = [
            'role' => BelongsTo::class,
            'discussions' => HasMany::class,
            'messages' => HasMany::class,
            'votes' => HasMany::class,
            'tasks' => HasMany::class,
            'announcements' => HasMany::class,
            'notifications' => HasMany::class,
            'documents' => HasMany::class,
        ];

        foreach ($relations as $relation => $expectedType) {
            $method = new ReflectionMethod(User::class, $relation);

            $this->assertTrue($method->isPublic(), "Relasi {$relation} harus public.");
            $this->assertSame(
                $expectedType,
                (string) $method->getReturnType(),
                "Tipe relasi {$relation} tidak sesuai."
            );
        }
    }

    public function test_user_keeps_authentication_and_notification_traits(): void
    {
        $traits = class_uses_recursive(User::class);

        $this->assertContains(HasApiTokens::class, $traits);
        $this->assertContains(HasFactory::class, $traits);
        $this->assertContains(Notifiable::class, $traits);
    }

    private function createRole(string $name): Role
    {
        return Role::create(['name' => $name]);
    }

    private function createPermission(string $name, string $group): Permission
    {
        return Permission::create([
            'name' => $name,
            'label' => $name,
            'group_name' => $group,
        ]);
    }

    private function createUser(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Pengguna Uji',
            'email' => Str::uuid()->toString().'@example.test',
            'password' => 'rahasia',
        ], $attributes));
    }
}
