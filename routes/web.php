<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Forum\DiscussionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — HIMASI Connect
|--------------------------------------------------------------------------
|
| Struktur route disusun per modul agar penambahan route pada task fitur
| tetap konsisten. Route nyata untuk setiap modul didaftarkan pada Task
| 4.19; konvensi nama route yang disepakati:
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

// Halaman awal sementara. Akan diarahkan ke login/dashboard pada Task 4.1/4.3.
Route::get('/', function () {
    return view('welcome');
})->name('home');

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

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('auth.password.request');

    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('auth.password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('auth.password.reset');

    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->name('auth.password.store');
});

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
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('auth.logout');
