<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AccountProtectionService;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Number of users shown per page.
     */
    private const PER_PAGE = 10;

    /**
     * Account status labels used by filters and views.
     *
     * @return array<string, string>
     */
    private function statuses(): array
    {
        return [
            'active' => __('Aktif'),
            'inactive' => __('Nonaktif'),
        ];
    }

    public function __construct(
        private readonly NotificationService $notifications,
        private readonly AccountProtectionService $accounts
    ) {}

    /**
     * Display the user list with search and filters.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $user = $request->user();

        $searchInput = $request->query('search');
        $search = is_string($searchInput) ? trim($searchInput) : '';

        $roleInput = $request->query('role');
        $roleId = is_string($roleInput) && ctype_digit($roleInput) && (int) $roleInput > 0
            ? (int) $roleInput
            : null;

        if ($roleId !== null && ! Role::query()->whereKey($roleId)->exists()) {
            $roleId = null;
        }

        $positionInput = $request->query('position');
        $position = is_string($positionInput) && trim($positionInput) !== ''
            ? trim($positionInput)
            : null;

        if ($position !== null && mb_strlen($position) > 255) {
            $position = null;
        }

        $statusInput = $request->query('status');
        $status = is_string($statusInput) && array_key_exists($statusInput, $this->statuses())
            ? $statusInput
            : null;

        $users = User::query()
            ->with('role:id,name')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $like = '%'.$search.'%';

                    $query->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('nim/nip', 'like', $like)
                        ->orWhere('no_hp', 'like', $like)
                        ->orWhere('prodi', 'like', $like);
                });
            })
            ->when($roleId !== null, fn (Builder $query): Builder => $query->where('role_id', $roleId))
            ->when($position !== null, fn (Builder $query): Builder => $query->where('position', $position))
            ->when($status !== null, fn (Builder $query): Builder => $query->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $roleSummary = Role::query()
            ->withCount(['users', 'permissions'])
            ->orderBy('name')
            ->get();

        return view('admin.users.index', [
            'users' => $users,
            'roleSummary' => $roleSummary,
            'roles' => $this->availableRoles(),
            'positions' => $this->availablePositions(),
            'search' => $search,
            'roleId' => $roleId,
            'position' => $position,
            'status' => $status,
            'statuses' => $this->statuses(),
            'stats' => $this->stats(),
            'usersWithoutRole' => User::query()->whereNull('role_id')->count(),
            'unreadNotifications' => $this->notifications->unreadCount($user),
        ]);
    }

    /**
     * Show the form for creating a new account.
     */
    public function create(Request $request): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.create', [
            'managedUser' => null,
            'roles' => $this->availableRoles(),
            'positions' => $this->availablePositions(),
            'unreadNotifications' => $this->notifications->unreadCount($request->user()),
        ]);
    }

    /**
     * Store a newly created account.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validated();
        $data['role_id'] = (int) $data['role_id'];
        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = true;

        $managedUser = User::create($data);

        return redirect()
            ->route('admin.users.show', $managedUser)
            ->with('status', __('Pengguna berhasil ditambahkan.'));
    }

    /**
     * Display the given account.
     */
    public function show(Request $request, User $managedUser): View
    {
        $this->authorize('view', $managedUser);

        $managedUser->loadMissing('role.permissions');

        return view('admin.users.show', [
            'managedUser' => $managedUser,
            'unreadNotifications' => $this->notifications->unreadCount($request->user()),
        ]);
    }

    /**
     * Show the form for editing the given account.
     */
    public function edit(Request $request, User $managedUser): View
    {
        $this->authorize('update', $managedUser);

        return view('admin.users.edit', [
            'managedUser' => $managedUser,
            'roles' => $this->availableRoles(),
            'positions' => $this->availablePositions(),
            'unreadNotifications' => $this->notifications->unreadCount($request->user()),
        ]);
    }

    /**
     * Update the given account without changing its password or status.
     */
    public function update(UpdateUserRequest $request, User $managedUser): RedirectResponse
    {
        $this->authorize('update', $managedUser);

        $this->accounts->updateAccount(
            $request->user(),
            $managedUser,
            $request->validated()
        );

        return redirect()
            ->route('admin.users.show', $managedUser)
            ->with('status', __('Data pengguna berhasil diperbarui.'));
    }

    /**
     * Toggle the given account's active status.
     */
    public function toggleActive(Request $request, User $managedUser): RedirectResponse
    {
        $this->authorize('toggleActive', $managedUser);

        try {
            $managedUser = $this->accounts->toggleActive($request->user(), $managedUser);
        } catch (ValidationException $exception) {
            return back()->with(
                'error',
                $exception->validator->errors()->first('is_active')
            );
        }

        $message = $managedUser->is_active
            ? __('Akun pengguna berhasil diaktifkan.')
            : __('Akun pengguna berhasil dinonaktifkan.');

        return back()->with('status', $message);
    }

    /**
     * Send a password reset link to the given account.
     */
    public function resetPassword(User $managedUser): RedirectResponse
    {
        $this->authorize('resetPassword', $managedUser);

        $status = Password::sendResetLink([
            'email' => $managedUser->email,
        ]);

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with(
                'status',
                __('Tautan reset password untuk :name telah dikirim ke :email.', [
                    'name' => $managedUser->name,
                    'email' => $managedUser->email,
                ])
            );
        }

        return back()->with('error', __($status));
    }

    /**
     * Build the account statistics shown on the index page.
     *
     * @return array<int, array{label: string, value: int, icon: string, tone: string, hint: string}>
     */
    private function stats(): array
    {
        return [
            [
                'label' => __('Total Pengguna'),
                'value' => User::query()->count(),
                'icon' => 'bi-people',
                'tone' => 'primary',
                'hint' => __('Akun terdaftar'),
            ],
            [
                'label' => __('Pengguna Aktif'),
                'value' => User::query()->where('is_active', true)->count(),
                'icon' => 'bi-person-check',
                'tone' => 'success',
                'hint' => __('Dapat mengakses sistem'),
            ],
            [
                'label' => __('Pengguna Nonaktif'),
                'value' => User::query()->where('is_active', false)->count(),
                'icon' => 'bi-person-dash',
                'tone' => 'secondary',
                'hint' => __('Akses sedang dibatasi'),
            ],
            [
                'label' => __('Total Peran'),
                'value' => Role::query()->count(),
                'icon' => 'bi-shield-check',
                'tone' => 'info',
                'hint' => __('Peran pengguna'),
            ],
        ];
    }

    /**
     * Get the roles available for account assignment.
     *
     * @return Collection<int, Role>
     */
    private function availableRoles(): Collection
    {
        return Role::query()
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Get the distinct positions already used by accounts.
     *
     * @return Collection<int, string>
     */
    private function availablePositions(): Collection
    {
        return User::query()
            ->whereNotNull('position')
            ->where('position', '<>', '')
            ->distinct()
            ->orderBy('position')
            ->pluck('position');
    }
}
