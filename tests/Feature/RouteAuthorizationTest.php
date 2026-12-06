<?php

namespace Tests\Feature;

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
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RouteAuthorizationTest extends TestCase
{
    /**
     * Every web route that belongs to the Fase 4 feature set.
     *
     * @var array<int, string>
     */
    private const ROUTE_NAMES = [
        'home',
        'auth.login',
        'auth.login.store',
        'auth.password.request',
        'auth.password.email',
        'auth.password.reset',
        'auth.password.store',
        'auth.logout',
        'dashboard',
        'forum.index',
        'forum.create',
        'forum.store',
        'forum.show',
        'forum.messages.store',
        'forum.close',
        'voting.index',
        'voting.create',
        'voting.store',
        'voting.show',
        'voting.vote',
        'voting.close',
        'activities.index',
        'activities.create',
        'activities.store',
        'activities.show',
        'activities.edit',
        'activities.update',
        'activities.destroy',
        'activities.tasks.store',
        'activities.tasks.update',
        'activities.tasks.destroy',
        'announcements.index',
        'announcements.create',
        'announcements.store',
        'announcements.show',
        'announcements.edit',
        'announcements.update',
        'announcements.destroy',
        'announcements.publish',
        'announcements.archive',
        'documents.index',
        'documents.create',
        'documents.store',
        'documents.download',
        'documents.show',
        'documents.edit',
        'documents.update',
        'documents.destroy',
        'notifications.index',
        'notifications.unread-count',
        'notifications.mark-all-read',
        'notifications.mark-read',
        'profile.edit',
        'profile.update',
        'profile.password.update',
        'admin.users.index',
        'admin.users.create',
        'admin.users.store',
        'admin.users.show',
        'admin.users.edit',
        'admin.users.update',
        'admin.users.toggle-active',
        'admin.users.reset-password',
        'admin.roles.index',
        'admin.roles.create',
        'admin.roles.store',
        'admin.roles.permissions.edit',
        'admin.roles.permissions.update',
        'admin.roles.show',
        'admin.roles.edit',
        'admin.roles.update',
        'admin.roles.destroy',
    ];

    /**
     * Expected URI patterns for routes with model parameters.
     *
     * @var array<string, string>
     */
    private const PARAMETERIZED_URIS = [
        'forum.show' => 'forum/{discussion}',
        'forum.messages.store' => 'forum/{discussion}/messages',
        'forum.close' => 'forum/{discussion}/close',
        'voting.show' => 'voting/{voting}',
        'voting.vote' => 'voting/{voting}/vote',
        'voting.close' => 'voting/{voting}/close',
        'activities.show' => 'activities/{activity}',
        'activities.edit' => 'activities/{activity}/edit',
        'activities.update' => 'activities/{activity}',
        'activities.destroy' => 'activities/{activity}',
        'activities.tasks.store' => 'activities/{activity}/tasks',
        'activities.tasks.update' => 'activities/{activity}/tasks/{task}',
        'activities.tasks.destroy' => 'activities/{activity}/tasks/{task}',
        'announcements.show' => 'announcements/{announcement}',
        'announcements.edit' => 'announcements/{announcement}/edit',
        'announcements.update' => 'announcements/{announcement}',
        'announcements.destroy' => 'announcements/{announcement}',
        'announcements.publish' => 'announcements/{announcement}/publish',
        'announcements.archive' => 'announcements/{announcement}/archive',
        'documents.download' => 'documents/{document}/download',
        'documents.show' => 'documents/{document}',
        'documents.edit' => 'documents/{document}/edit',
        'documents.update' => 'documents/{document}',
        'documents.destroy' => 'documents/{document}',
        'notifications.mark-read' => 'notifications/{notification}/read',
        'admin.users.show' => 'admin/users/{managedUser}',
        'admin.users.edit' => 'admin/users/{managedUser}/edit',
        'admin.users.update' => 'admin/users/{managedUser}',
        'admin.users.toggle-active' => 'admin/users/{managedUser}/toggle-active',
        'admin.users.reset-password' => 'admin/users/{managedUser}/reset-password',
        'admin.roles.permissions.edit' => 'admin/roles/{role}/permissions',
        'admin.roles.permissions.update' => 'admin/roles/{role}/permissions',
        'admin.roles.show' => 'admin/roles/{role}',
        'admin.roles.edit' => 'admin/roles/{role}/edit',
        'admin.roles.update' => 'admin/roles/{role}',
        'admin.roles.destroy' => 'admin/roles/{role}',
    ];

    /**
     * Permission middleware expected for each module route.
     *
     * @var array<string, array<int, string>>
     */
    private const PERMISSION_MIDDLEWARE = [
        'forum.view' => ['forum.index', 'forum.show'],
        'forum.create' => ['forum.create', 'forum.store'],
        'forum.reply' => ['forum.messages.store'],
        'forum.close' => ['forum.close'],
        'voting.view' => ['voting.index', 'voting.show'],
        'voting.create' => ['voting.create', 'voting.store'],
        'voting.vote' => ['voting.vote'],
        'voting.close' => ['voting.close'],
        'activity.view' => ['activities.index', 'activities.show'],
        'activity.create' => ['activities.create', 'activities.store'],
        'activity.update' => ['activities.edit', 'activities.update'],
        'activity.delete' => ['activities.destroy'],
        'activity.task.manage' => [
            'activities.tasks.store',
            'activities.tasks.update',
            'activities.tasks.destroy',
        ],
        'announcement.view' => ['announcements.index', 'announcements.show'],
        'announcement.create' => ['announcements.create', 'announcements.store'],
        'announcement.update' => ['announcements.edit', 'announcements.update'],
        'announcement.delete' => ['announcements.destroy'],
        'announcement.publish' => ['announcements.publish'],
        'announcement.archive' => ['announcements.archive'],
        'document.view' => ['documents.index', 'documents.show'],
        'document.create' => ['documents.create', 'documents.store'],
        'document.update' => ['documents.edit', 'documents.update'],
        'document.delete' => ['documents.destroy'],
        'document.download' => ['documents.download'],
        'notification.view' => ['notifications.index', 'notifications.unread-count'],
        'notification.mark-all-read' => ['notifications.mark-all-read'],
        'notification.mark-read' => ['notifications.mark-read'],
        'profile.view' => ['profile.edit'],
        'profile.update' => ['profile.update'],
        'profile.change-password' => ['profile.password.update'],
        'user.view' => ['admin.users.index', 'admin.users.show'],
        'user.create' => ['admin.users.create', 'admin.users.store'],
        'user.update' => ['admin.users.edit', 'admin.users.update'],
        'user.toggle-active' => ['admin.users.toggle-active'],
        'user.reset-password' => ['admin.users.reset-password'],
        'role.view' => ['admin.roles.index', 'admin.roles.show'],
        'role.create' => ['admin.roles.create', 'admin.roles.store'],
        'role.update' => ['admin.roles.edit', 'admin.roles.update'],
        'role.delete' => ['admin.roles.destroy'],
        'role.assign-permission' => [
            'admin.roles.permissions.edit',
            'admin.roles.permissions.update',
        ],
    ];

    /**
     * Policy middleware expected for routes backed by a policy.
     *
     * @var array<string, string>
     */
    private const CAN_MIDDLEWARE = [
        'forum.messages.store' => 'can:reply,discussion',
        'forum.close' => 'can:close,discussion',
        'activities.tasks.store' => 'can:create,App\Models\Task',
        'activities.tasks.update' => 'can:update,task',
        'activities.tasks.destroy' => 'can:delete,task',
        'announcements.index' => 'can:viewAny,App\Models\Announcement',
        'announcements.create' => 'can:create,App\Models\Announcement',
        'announcements.store' => 'can:create,App\Models\Announcement',
        'announcements.show' => 'can:view,announcement',
        'announcements.edit' => 'can:update,announcement',
        'announcements.update' => 'can:update,announcement',
        'announcements.destroy' => 'can:delete,announcement',
        'announcements.publish' => 'can:publish,announcement',
        'announcements.archive' => 'can:archive,announcement',
        'documents.index' => 'can:viewAny,App\Models\Document',
        'documents.create' => 'can:create,App\Models\Document',
        'documents.store' => 'can:create,App\Models\Document',
        'documents.download' => 'can:download,document',
        'documents.show' => 'can:view,document',
        'documents.edit' => 'can:update,document',
        'documents.update' => 'can:update,document',
        'documents.destroy' => 'can:delete,document',
        'admin.users.index' => 'can:viewAny,App\Models\User',
        'admin.users.create' => 'can:create,App\Models\User',
        'admin.users.store' => 'can:create,App\Models\User',
        'admin.users.show' => 'can:view,managedUser',
        'admin.users.edit' => 'can:update,managedUser',
        'admin.users.update' => 'can:update,managedUser',
        'admin.users.toggle-active' => 'can:toggleActive,managedUser',
        'admin.users.reset-password' => 'can:resetPassword,managedUser',
        'admin.roles.index' => 'can:viewAny,App\Models\Role',
        'admin.roles.create' => 'can:create,App\Models\Role',
        'admin.roles.store' => 'can:create,App\Models\Role',
        'admin.roles.permissions.edit' => 'can:assignPermission,role',
        'admin.roles.permissions.update' => 'can:assignPermission,role',
        'admin.roles.show' => 'can:view,role',
        'admin.roles.edit' => 'can:update,role',
        'admin.roles.update' => 'can:update,role',
        'admin.roles.destroy' => 'can:delete,role',
    ];

    public function test_all_fase_4_route_names_are_registered(): void
    {
        foreach (self::ROUTE_NAMES as $name) {
            $this->assertTrue(Route::has($name), "Route {$name} tidak terdaftar.");
        }
    }

    public function test_parameterized_routes_keep_their_expected_uri_patterns(): void
    {
        foreach (self::PARAMETERIZED_URIS as $name => $uri) {
            $route = $this->route($name);

            $this->assertSame($uri, $route->uri(), "URI route {$name} tidak sesuai.");
        }
    }

    public function test_module_routes_use_auth_active_and_permission_middleware(): void
    {
        foreach (self::PERMISSION_MIDDLEWARE as $permission => $routeNames) {
            foreach ($routeNames as $name) {
                $middleware = $this->route($name)->gatherMiddleware();

                $this->assertContains('auth', $middleware, "Route {$name} tidak memakai auth.");
                $this->assertContains('active', $middleware, "Route {$name} tidak memakai active.");
                $this->assertContains(
                    'permission:'.$permission,
                    $middleware,
                    "Route {$name} tidak memakai permission:{$permission}."
                );
            }
        }
    }

    public function test_dashboard_and_logout_use_the_expected_authentication_middleware(): void
    {
        $dashboard = $this->route('dashboard')->gatherMiddleware();

        $this->assertContains('auth', $dashboard);
        $this->assertContains('active', $dashboard);

        $logout = $this->route('auth.logout')->gatherMiddleware();

        $this->assertContains('auth', $logout);
        $this->assertNotContains('active', $logout);
    }

    public function test_policy_backed_routes_use_can_middleware(): void
    {
        foreach (self::CAN_MIDDLEWARE as $name => $can) {
            $this->assertContains(
                $can,
                $this->route($name)->gatherMiddleware(),
                "Route {$name} tidak memakai {$can}."
            );
        }
    }

    public function test_activity_task_routes_enforce_scoped_bindings(): void
    {
        foreach ([
            'activities.tasks.store',
            'activities.tasks.update',
            'activities.tasks.destroy',
        ] as $name) {
            $this->assertTrue(
                $this->route($name)->enforcesScopedBindings(),
                "Route {$name} tidak memakai scopeBindings()."
            );
        }

        $this->assertFalse($this->route('activities.show')->enforcesScopedBindings());
    }

    public function test_notification_static_routes_are_matched_before_the_dynamic_route(): void
    {
        $this->assertSame(
            'notifications.unread-count',
            $this->matchRoute('GET', '/notifications/unread-count')
        );

        $this->assertSame(
            'notifications.mark-all-read',
            $this->matchRoute('PATCH', '/notifications/read-all')
        );

        $this->assertSame(
            'notifications.mark-read',
            $this->matchRoute('PATCH', '/notifications/123/read')
        );
    }

    public function test_all_model_policies_are_registered(): void
    {
        $policies = [
            Announcement::class => AnnouncementPolicy::class,
            Discussion::class => DiscussionPolicy::class,
            Document::class => DocumentPolicy::class,
            Role::class => RolePolicy::class,
            Task::class => TaskPolicy::class,
            User::class => UserPolicy::class,
        ];

        foreach ($policies as $model => $policy) {
            $this->assertInstanceOf(
                $policy,
                Gate::getPolicyFor($model),
                "Policy {$policy} tidak terdaftar untuk {$model}."
            );
        }
    }

    /**
     * Resolve a named route or fail the test.
     */
    private function route(string $name): RoutingRoute
    {
        $route = Route::getRoutes()->getByName($name);

        $this->assertNotNull($route, "Route {$name} tidak terdaftar.");

        return $route;
    }

    /**
     * Resolve the route name matched by the given method and URI.
     */
    private function matchRoute(string $method, string $uri): ?string
    {
        return Route::getRoutes()
            ->match(Request::create($uri, $method))
            ->getName();
    }
}
