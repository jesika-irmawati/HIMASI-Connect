<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\ActivityTaskController;
use App\Http\Controllers\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\Forum\DiscussionController;
use App\Http\Controllers\Forum\MessageController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Voting\VoteController;
use App\Http\Controllers\Voting\VotingController;
use App\Models\Announcement;
use App\Models\Document;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — HIMASI Connect
|--------------------------------------------------------------------------
|
| Struktur route disusun per modul dengan konvensi nama route berikut:
|
| auth.*          Login, logout, dan reset password
| dashboard       Beranda setelah login
| forum.*         Forum diskusi dan balasan
| voting.*        Voting dan hasil
| activities.*    Manajemen kegiatan dan pembagian tugas
| announcements.* Pengumuman kegiatan
| documents.*     Manajemen dokumentasi
| notifications.* Notifikasi
| profile.*       Profil pengguna
| admin.*         Manajemen pengguna, role, dan hak akses
|
*/

Route::get('/', function () {
    return redirect()->route('dashboard');
})->middleware(['auth', 'active'])->name('home');

/*
|--------------------------------------------------------------------------
| Route Tamu
|--------------------------------------------------------------------------
|
| Route login dan reset password menggunakan middleware `guest`.
|
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('auth.login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->name('auth.login.store');

    Route::get('/auth/google/redirect', [GoogleLoginController::class, 'redirect'])
        ->name('auth.google.redirect');

    Route::get('/auth/google/callback', [GoogleLoginController::class, 'callback'])
        ->name('auth.google.callback');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('auth.password.request');

    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('auth.password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('auth.password.reset');

    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->name('auth.password.store');
});

Route::match(['GET', 'POST'], '/locale/{locale}', [LocaleController::class, 'update'])
    ->name('locale.update');

/*
|--------------------------------------------------------------------------
| Route Terautentikasi
|--------------------------------------------------------------------------
|
| Dashboard dan forum hanya dapat diakses pengguna aktif yang sudah login.
| Setiap route modul memakai permission sesuai hak aksesnya. Route logout
| memakai middleware `auth` saja agar akun nonaktif tetap dapat mengakhiri
| sesinya. Route modul lain didaftarkan pada task fiturnya masing-masing.
|
*/

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/forum', [DiscussionController::class, 'index'])
        ->middleware('permission:forum.view')
        ->name('forum.index');

    Route::get('/forum/create', [DiscussionController::class, 'create'])
        ->middleware('permission:forum.create')
        ->name('forum.create');

    Route::post('/forum', [DiscussionController::class, 'store'])
        ->middleware('permission:forum.create')
        ->middleware('throttle:writes')
        ->name('forum.store');

    Route::get('/forum/{discussion}', [DiscussionController::class, 'show'])
        ->whereNumber('discussion')
        ->middleware('permission:forum.view')
        ->name('forum.show');

    Route::post('/forum/{discussion}/messages', [MessageController::class, 'store'])
        ->whereNumber('discussion')
        ->middleware('permission:forum.reply')
        ->can('reply', 'discussion')
        ->middleware('throttle:writes')
        ->name('forum.messages.store');

    Route::patch('/forum/{discussion}/close', [DiscussionController::class, 'close'])
        ->whereNumber('discussion')
        ->middleware('permission:forum.close')
        ->can('close', 'discussion')
        ->middleware('throttle:writes')
        ->name('forum.close');

    Route::get('/voting', [VotingController::class, 'index'])
        ->middleware('permission:voting.view')
        ->name('voting.index');

    Route::get('/voting/create', [VotingController::class, 'create'])
        ->middleware('permission:voting.create')
        ->name('voting.create');

    Route::post('/voting', [VotingController::class, 'store'])
        ->middleware('permission:voting.create')
        ->middleware('throttle:writes')
        ->name('voting.store');

    Route::get('/voting/{voting}', [VoteController::class, 'show'])
        ->whereNumber('voting')
        ->middleware('permission:voting.view')
        ->name('voting.show');

    Route::post('/voting/{voting}/vote', [VoteController::class, 'store'])
        ->whereNumber('voting')
        ->middleware('permission:voting.vote')
        ->middleware('throttle:writes')
        ->name('voting.vote');

    Route::patch('/voting/{voting}/close', [VotingController::class, 'close'])
        ->whereNumber('voting')
        ->middleware('permission:voting.close')
        ->middleware('throttle:writes')
        ->name('voting.close');

    Route::get('/activities', [ActivityController::class, 'index'])
        ->middleware('permission:activity.view')
        ->name('activities.index');

    Route::get('/activities/create', [ActivityController::class, 'create'])
        ->middleware('permission:activity.create')
        ->name('activities.create');

    Route::post('/activities', [ActivityController::class, 'store'])
        ->middleware('permission:activity.create')
        ->middleware('throttle:writes')
        ->name('activities.store');

    Route::get('/activities/{activity}', [ActivityController::class, 'show'])
        ->whereNumber('activity')
        ->middleware('permission:activity.view')
        ->name('activities.show');

    Route::get('/activities/{activity}/edit', [ActivityController::class, 'edit'])
        ->whereNumber('activity')
        ->middleware('permission:activity.update')
        ->name('activities.edit');

    Route::put('/activities/{activity}', [ActivityController::class, 'update'])
        ->whereNumber('activity')
        ->middleware('permission:activity.update')
        ->middleware('throttle:writes')
        ->name('activities.update');

    Route::delete('/activities/{activity}', [ActivityController::class, 'destroy'])
        ->whereNumber('activity')
        ->middleware('permission:activity.delete')
        ->middleware('throttle:writes')
        ->name('activities.destroy');

    Route::post('/activities/{activity}/tasks', [ActivityTaskController::class, 'store'])
        ->whereNumber('activity')
        ->middleware('permission:activity.task.manage')
        ->can('create', Task::class)
        ->scopeBindings()
        ->middleware('throttle:writes')
        ->name('activities.tasks.store');

    Route::put('/activities/{activity}/tasks/{task}', [ActivityTaskController::class, 'update'])
        ->whereNumber(['activity', 'task'])
        ->middleware('permission:activity.task.manage')
        ->can('update', 'task')
        ->scopeBindings()
        ->middleware('throttle:writes')
        ->name('activities.tasks.update');

    Route::delete('/activities/{activity}/tasks/{task}', [ActivityTaskController::class, 'destroy'])
        ->whereNumber(['activity', 'task'])
        ->middleware('permission:activity.task.manage')
        ->can('delete', 'task')
        ->scopeBindings()
        ->middleware('throttle:writes')
        ->name('activities.tasks.destroy');

    Route::get('/announcements', [AnnouncementController::class, 'index'])
        ->middleware('permission:announcement.view')
        ->can('viewAny', Announcement::class)
        ->name('announcements.index');

    Route::get('/announcements/create', [AnnouncementController::class, 'create'])
        ->middleware('permission:announcement.create')
        ->can('create', Announcement::class)
        ->name('announcements.create');

    Route::post('/announcements', [AnnouncementController::class, 'store'])
        ->middleware('permission:announcement.create')
        ->can('create', Announcement::class)
        ->middleware('throttle:writes')
        ->name('announcements.store');

    Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])
        ->whereNumber('announcement')
        ->middleware('permission:announcement.view')
        ->can('view', 'announcement')
        ->name('announcements.show');

    Route::get('/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])
        ->whereNumber('announcement')
        ->middleware('permission:announcement.update')
        ->can('update', 'announcement')
        ->name('announcements.edit');

    Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])
        ->whereNumber('announcement')
        ->middleware('permission:announcement.update')
        ->can('update', 'announcement')
        ->middleware('throttle:writes')
        ->name('announcements.update');

    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])
        ->whereNumber('announcement')
        ->middleware('permission:announcement.delete')
        ->can('delete', 'announcement')
        ->middleware('throttle:writes')
        ->name('announcements.destroy');

    Route::patch('/announcements/{announcement}/publish', [AnnouncementController::class, 'publish'])
        ->whereNumber('announcement')
        ->middleware('permission:announcement.publish')
        ->can('publish', 'announcement')
        ->middleware('throttle:writes')
        ->name('announcements.publish');

    Route::patch('/announcements/{announcement}/archive', [AnnouncementController::class, 'archive'])
        ->whereNumber('announcement')
        ->middleware('permission:announcement.archive')
        ->can('archive', 'announcement')
        ->middleware('throttle:writes')
        ->name('announcements.archive');

    Route::get('/documents', [DocumentController::class, 'index'])
        ->middleware('permission:document.view')
        ->can('viewAny', Document::class)
        ->name('documents.index');

    Route::get('/documents/create', [DocumentController::class, 'create'])
        ->middleware('permission:document.create')
        ->can('create', Document::class)
        ->name('documents.create');

    Route::post('/documents', [DocumentController::class, 'store'])
        ->middleware('permission:document.create')
        ->can('create', Document::class)
        ->middleware('throttle:writes')
        ->name('documents.store');

    Route::get('/documents/{document}/download', DocumentDownloadController::class)
        ->whereNumber('document')
        ->middleware('permission:document.download')
        ->can('download', 'document')
        ->name('documents.download');

    Route::get('/documents/{document}', [DocumentController::class, 'show'])
        ->whereNumber('document')
        ->middleware('permission:document.view')
        ->can('view', 'document')
        ->name('documents.show');

    Route::get('/documents/{document}/edit', [DocumentController::class, 'edit'])
        ->whereNumber('document')
        ->middleware('permission:document.update')
        ->can('update', 'document')
        ->name('documents.edit');

    Route::put('/documents/{document}', [DocumentController::class, 'update'])
        ->whereNumber('document')
        ->middleware('permission:document.update')
        ->can('update', 'document')
        ->middleware('throttle:writes')
        ->name('documents.update');

    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])
        ->whereNumber('document')
        ->middleware('permission:document.delete')
        ->can('delete', 'document')
        ->middleware('throttle:writes')
        ->name('documents.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])
        ->middleware('permission:notification.view')
        ->name('notifications.index');

    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])
        ->middleware('permission:notification.view')
        ->name('notifications.unread-count');

    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
        ->middleware('permission:notification.mark-all-read')
        ->middleware('throttle:writes')
        ->name('notifications.mark-all-read');

    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->whereNumber('notification')
        ->middleware('permission:notification.mark-read')
        ->middleware('throttle:writes')
        ->name('notifications.mark-read');

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->middleware('permission:profile.view')
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->middleware('permission:profile.update')
        ->middleware('throttle:writes')
        ->name('profile.update');

    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('permission:profile.change-password')
        ->middleware('throttle:sensitive-writes')
        ->name('profile.password.update');

    Route::get('/admin/users', [AdminUserController::class, 'index'])
        ->middleware('permission:user.view')
        ->can('viewAny', User::class)
        ->name('admin.users.index');

    Route::get('/admin/users/create', [AdminUserController::class, 'create'])
        ->middleware('permission:user.create')
        ->can('create', User::class)
        ->name('admin.users.create');

    Route::post('/admin/users', [AdminUserController::class, 'store'])
        ->middleware('permission:user.create')
        ->can('create', User::class)
        ->middleware('throttle:admin-writes')
        ->name('admin.users.store');

    Route::get('/admin/users/{managedUser}', [AdminUserController::class, 'show'])
        ->whereNumber('managedUser')
        ->middleware('permission:user.view')
        ->can('view', 'managedUser')
        ->name('admin.users.show');

    Route::get('/admin/users/{managedUser}/edit', [AdminUserController::class, 'edit'])
        ->whereNumber('managedUser')
        ->middleware('permission:user.update')
        ->can('update', 'managedUser')
        ->name('admin.users.edit');

    Route::put('/admin/users/{managedUser}', [AdminUserController::class, 'update'])
        ->whereNumber('managedUser')
        ->middleware('permission:user.update')
        ->can('update', 'managedUser')
        ->middleware('throttle:admin-writes')
        ->name('admin.users.update');

    Route::patch('/admin/users/{managedUser}/toggle-active', [AdminUserController::class, 'toggleActive'])
        ->whereNumber('managedUser')
        ->middleware('permission:user.toggle-active')
        ->can('toggleActive', 'managedUser')
        ->middleware('throttle:admin-writes')
        ->name('admin.users.toggle-active');

    Route::post('/admin/users/{managedUser}/reset-password', [AdminUserController::class, 'resetPassword'])
        ->whereNumber('managedUser')
        ->middleware('permission:user.reset-password')
        ->can('resetPassword', 'managedUser')
        ->middleware('throttle:sensitive-writes')
        ->name('admin.users.reset-password');

    Route::get('/admin/roles', [AdminRoleController::class, 'index'])
        ->middleware('permission:role.view')
        ->can('viewAny', Role::class)
        ->name('admin.roles.index');

    Route::get('/admin/roles/create', [AdminRoleController::class, 'create'])
        ->middleware('permission:role.create')
        ->can('create', Role::class)
        ->name('admin.roles.create');

    Route::post('/admin/roles', [AdminRoleController::class, 'store'])
        ->middleware('permission:role.create')
        ->can('create', Role::class)
        ->middleware('throttle:admin-writes')
        ->name('admin.roles.store');

    Route::get('/admin/roles/{role}/permissions', [AdminRoleController::class, 'editPermissions'])
        ->whereNumber('role')
        ->middleware('permission:role.assign-permission')
        ->can('assignPermission', 'role')
        ->name('admin.roles.permissions.edit');

    Route::put('/admin/roles/{role}/permissions', [AdminRoleController::class, 'updatePermissions'])
        ->whereNumber('role')
        ->middleware('permission:role.assign-permission')
        ->can('assignPermission', 'role')
        ->middleware('throttle:admin-writes')
        ->name('admin.roles.permissions.update');

    Route::get('/admin/roles/{role}', [AdminRoleController::class, 'show'])
        ->whereNumber('role')
        ->middleware('permission:role.view')
        ->can('view', 'role')
        ->name('admin.roles.show');

    Route::get('/admin/roles/{role}/edit', [AdminRoleController::class, 'edit'])
        ->whereNumber('role')
        ->middleware('permission:role.update')
        ->can('update', 'role')
        ->name('admin.roles.edit');

    Route::put('/admin/roles/{role}', [AdminRoleController::class, 'update'])
        ->whereNumber('role')
        ->middleware('permission:role.update')
        ->can('update', 'role')
        ->middleware('throttle:admin-writes')
        ->name('admin.roles.update');

    Route::delete('/admin/roles/{role}', [AdminRoleController::class, 'destroy'])
        ->whereNumber('role')
        ->middleware('permission:role.delete')
        ->can('delete', 'role')
        ->middleware('throttle:admin-writes')
        ->name('admin.roles.destroy');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('auth.logout');
