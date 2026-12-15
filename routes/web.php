<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BahanBakuController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ResepController;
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

    // Fitur khusus Admin
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        // Mengelola Data Menu (SCP-003)
        // Parameter {id} agar sama dengan edit(id), update(request, id), destroy(id)
        Route::resource('menu', MenuController::class)
            ->except('show')
            ->parameters(['menu' => 'id'])
            ->whereNumber('id');

        // Mengelola Data Bahan Baku (SCP-004)
        // Form tambah/ubah berupa modal di halaman daftar, jadi tanpa create dan edit
        Route::resource('bahan-baku', BahanBakuController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['bahan-baku' => 'id'])
            ->whereNumber('id');

        // Mapping Resep (SCP-004). Sesuai class diagram: create(idMenu) dan
        // update/destroy dengan {id} = id_menu (satu resep = semua baris milik satu menu)
        Route::get('resep', [ResepController::class, 'index'])->name('resep.index');
        Route::get('resep/create/{idMenu}', [ResepController::class, 'create'])
            ->whereNumber('idMenu')
            ->name('resep.create');
        Route::post('resep', [ResepController::class, 'store'])->name('resep.store');
        Route::put('resep/{id}', [ResepController::class, 'update'])->whereNumber('id')->name('resep.update');
        Route::delete('resep/{id}', [ResepController::class, 'destroy'])->whereNumber('id')->name('resep.destroy');
    });
});
