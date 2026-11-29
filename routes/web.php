<?php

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
| Route login dan reset password menggunakan middleware `guest` dan akan
| didaftarkan pada Task 4.1-4.2.
|
*/

/*
|--------------------------------------------------------------------------
| Route Terautentikasi
|--------------------------------------------------------------------------
|
| Route aplikasi menggunakan middleware `auth` dan `active` (Task 5.1).
| Route per modul didaftarkan pada Task 4.19.
|
*/
