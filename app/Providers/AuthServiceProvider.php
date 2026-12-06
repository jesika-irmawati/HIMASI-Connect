<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use App\Models\Announcement;
use App\Models\Discussion;
use App\Models\Document;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Policies\AnnouncementPolicy;
use App\Policies\DiscussionPolicy;
use App\Policies\DocumentPolicy;
use App\Policies\RolePolicy;
use App\Policies\TaskPolicy;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Announcement::class => AnnouncementPolicy::class,
        Discussion::class => DiscussionPolicy::class,
        Document::class => DocumentPolicy::class,
        Role::class => RolePolicy::class,
        Task::class => TaskPolicy::class,
        User::class => UserPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Permission checks use the role-based permissions on the User model.
        // Super User is not granted an automatic bypass.
        Gate::define('permission', function (User $user, string|array ...$permissions): bool {
            $permissions = array_values(array_filter(
                array_map(
                    static fn (mixed $permission): string => trim((string) $permission),
                    Arr::flatten($permissions)
                ),
                static fn (string $permission): bool => $permission !== ''
            ));

            if ($permissions === [] || ! $user->isActive()) {
                return false;
            }

            foreach ($permissions as $permission) {
                if (! $user->hasPermission($permission)) {
                    return false;
                }
            }

            return true;
        });
    }
}
