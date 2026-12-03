<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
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
| Route login menggunakan middleware `guest`. Route reset password akan
| ditambahkan pada Task 4.2.
|
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('auth.login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->name('auth.login.store');
});

/*
|--------------------------------------------------------------------------
| Route Terautentikasi
|--------------------------------------------------------------------------
|
| Route logout memakai middleware `auth` saja agar akun nonaktif tetap
| dapat mengakhiri sesinya. Route modul lain didaftarkan pada Task 4.19.
|
*/

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('auth.logout');
