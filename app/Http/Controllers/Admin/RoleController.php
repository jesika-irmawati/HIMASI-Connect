<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRolePermissionsRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\NotificationService;
use App\Services\RoleProtectionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    /**
     * Number of roles shown per page.
     */
    private const PER_PAGE = 10;

    /**
     * Number of assigned users shown on the detail page.
     */
    private const USER_PREVIEW_LIMIT = 8;

    /**
     * Role type labels used by filters and views.
     *
     * @return array<string, string>
     */
    private function types(): array
    {
        return [
            'system' => __('Sistem'),
            'custom' => __('Kustom'),
        ];
    }

    public function __construct(
        private readonly NotificationService $notifications,
        private readonly RoleProtectionService $roleProtection
    ) {}

    /**
     * Display the role list with search and type filters.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Role::class);

        $searchInput = $request->query('search');
        $search = is_string($searchInput) ? trim($searchInput) : '';

        $typeInput = $request->query('type');
        $type = is_string($typeInput) && array_key_exists($typeInput, $this->types())
            ? $typeInput
            : null;

        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.$search.'%';

                $query->where(function (Builder $query) use ($like): void {
                    $query->where('name', 'like', $like)
                        ->orWhere('description', 'like', $like);
                });
            })
            ->when($type !== null, fn (Builder $query): Builder => $query->where('is_system', $type === 'system'))
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.roles.index', [
            'roles' => $roles,
            'search' => $search,
            'type' => $type,
            'types' => $this->types(),
            'stats' => $this->stats(),
            'permissionGroups' => Permission::grouped(),
            'totalPermissions' => Permission::query()->count(),
            'unreadNotifications' => $this->notifications->unreadCount($request->user()),
        ]);
    }

    /**
     * Show the form for creating a new role.
     */
    public function create(Request $request): View
    {
        $this->authorize('create', Role::class);

        return view('admin.roles.create', [
            'role' => null,
            'permissionGroups' => Permission::grouped(),
            'totalPermissions' => Permission::query()->count(),
            'unreadNotifications' => $this->notifications->unreadCount($request->user()),
        ]);
    }

    /**
     * Store a newly created role.
     */
    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $this->authorize('create', Role::class);

        $data = $request->validated();

        $role = Role::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_system' => false,
        ]);

        return redirect()
            ->route('admin.roles.show', $role)
            ->with('status', __('Peran berhasil ditambahkan. Atur hak akses agar peran dapat digunakan.'));
    }

    /**
     * Display the given role.
     */
    public function show(Request $request, Role $role): View
    {
        $this->authorize('view', $role);

        $role->load('permissions');
        $role->loadCount('users');

        $users = $role->users()
            ->orderBy('name')
            ->limit(self::USER_PREVIEW_LIMIT)
            ->get(['id', 'name', 'email', 'position', 'is_active']);

        return view('admin.roles.show', [
            'role' => $role,
            'groupedPermissions' => $role->permissions->sortBy('label')->groupBy('group_name'),
            'permissionCount' => $role->permissions->count(),
            'users' => $users,
            'usersCount' => $role->users_count,
            'unreadNotifications' => $this->notifications->unreadCount($request->user()),
        ]);
    }

    /**
     * Show the form for editing the given role.
     */
    public function edit(Request $request, Role $role): View
    {
        $this->authorize('update', $role);

        $role->loadCount(['users', 'permissions']);

        return view('admin.roles.edit', [
            'role' => $role,
            'permissionGroups' => Permission::grouped(),
            'totalPermissions' => Permission::query()->count(),
            'unreadNotifications' => $this->notifications->unreadCount($request->user()),
        ]);
    }

    /**
     * Update the given role without changing its type or permissions.
     */
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $this->authorize('update', $role);

        $data = $request->validated();

        if ($role->isSystem() || $role->name === 'Super User') {
            unset($data['name']);
        }

        $role->update($data);

        return redirect()
            ->route('admin.roles.show', $role)
            ->with('status', __('Data peran berhasil diperbarui.'));
    }

    /**
     * Delete the given custom role when it is not assigned to any user.
     */
    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $this->authorize('delete', $role);

        $this->roleProtection->delete($request->user(), $role);

        return redirect()
            ->route('admin.roles.index')
            ->with('status', __('Peran berhasil dihapus.'));
    }

    /**
     * Show the permission mapping form for the given role.
     */
    public function editPermissions(Request $request, Role $role): View
    {
        $this->authorize('assignPermission', $role);

        $role->load('permissions');

        return view('admin.roles.permissions', [
            'role' => $role,
            'permissionGroups' => Permission::grouped(),
            'selectedPermissions' => $role->permissions->pluck('id')->all(),
            'totalPermissions' => Permission::query()->count(),
            'unreadNotifications' => $this->notifications->unreadCount($request->user()),
        ]);
    }

    /**
     * Synchronise the permissions assigned to the given role.
     */
    public function updatePermissions(UpdateRolePermissionsRequest $request, Role $role): RedirectResponse
    {
        $this->authorize('assignPermission', $role);

        $data = $request->validated();
        $permissionIds = array_map('intval', $data['permissions'] ?? []);

        $this->roleProtection->syncPermissions(
            $request->user(),
            $role,
            $permissionIds
        );

        return redirect()
            ->route('admin.roles.show', $role)
            ->with('status', __('Hak akses peran berhasil diperbarui.'));
    }

    /**
     * Build the role statistics shown on the index page.
     *
     * @return array<int, array{label: string, value: int, icon: string, tone: string, hint: string}>
     */
    private function stats(): array
    {
        return [
            [
                'label' => __('Total Peran'),
                'value' => Role::query()->count(),
                'icon' => 'bi-shield-check',
                'tone' => 'primary',
                'hint' => __('Peran terdaftar'),
            ],
            [
                'label' => __('Peran Sistem'),
                'value' => Role::query()->where('is_system', true)->count(),
                'icon' => 'bi-lock',
                'tone' => 'info',
                'hint' => __('Dilindungi dari penghapusan'),
            ],
            [
                'label' => __('Peran Kustom'),
                'value' => Role::query()->where('is_system', false)->count(),
                'icon' => 'bi-shield',
                'tone' => 'success',
                'hint' => __('Dapat dikelola'),
            ],
            [
                'label' => __('Peran Digunakan'),
                'value' => Role::query()->whereHas('users')->count(),
                'icon' => 'bi-people',
                'tone' => 'warning',
                'hint' => __('Memiliki pengguna'),
            ],
        ];
    }
}
