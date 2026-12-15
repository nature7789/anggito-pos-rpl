<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MenuController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// Halaman tamu (belum login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.proses');
});

// Semua halaman selain login wajib login (SRS 5.1.3 d)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // DashboardAdminView
    Route::view('/admin/dashboard', 'dashboard.admin')
        ->middleware('role:admin')
        ->name('admin.dashboard');

    // DashboardKasirView
    Route::view('/kasir/dashboard', 'dashboard.kasir')
        ->middleware('role:kasir')
        ->name('kasir.dashboard');

    // Mengelola Data Menu (SCP-003), khusus Admin
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        // Parameter {id} agar sama dengan edit(id), update(request, id), destroy(id)
        Route::resource('menu', MenuController::class)
            ->except('show')
            ->parameters(['menu' => 'id'])
            ->whereNumber('id');
    });
});
