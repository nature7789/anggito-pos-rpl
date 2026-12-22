<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BahanBakuController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PengeluaranController;
use App\Http\Controllers\ResepController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\TutupKasirController;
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

    // DashboardAdminView / DashboardView: ringkasan omzet hari ini (SCP-005 d)
    Route::get('/admin/dashboard', [LaporanController::class, 'dashboard'])
        ->middleware('role:admin')
        ->name('admin.dashboard');

    // DashboardKasirView
    Route::view('/kasir/dashboard', 'dashboard.kasir')
        ->middleware('role:kasir')
        ->name('kasir.dashboard');

    // Mengelola Transaksi Penjualan (SCP-002): Kasir dan Admin/Pemilik
    Route::prefix('transaksi')->middleware('role:kasir,admin')->name('transaksi.')->group(function () {
        Route::get('/', [TransaksiController::class, 'index'])->name('index');
        Route::post('keranjang/{idMenu}', [TransaksiController::class, 'tambahKeKeranjang'])
            ->whereNumber('idMenu')
            ->name('keranjang.tambah');
        // {kunci} = baris keranjang (menu + catatan), mis. "12-3f9a1c0b"
        Route::patch('keranjang/{kunci}', [TransaksiController::class, 'ubahJumlah'])
            ->where('kunci', '[0-9]+-[a-f0-9]{8}')
            ->name('keranjang.ubah');
        Route::delete('keranjang/{kunci}', [TransaksiController::class, 'hapusDariKeranjang'])
            ->where('kunci', '[0-9]+-[a-f0-9]{8}')
            ->name('keranjang.hapus');

        // Pembayaran (class diagram 4.5.2.2, sequence 4.6.2)
        Route::post('tunai', [TransaksiController::class, 'prosesTunai'])->name('tunai');
        Route::post('qris', [TransaksiController::class, 'prosesQRIS'])->name('qris');
        Route::post('qris/konfirmasi', [TransaksiController::class, 'konfirmasiQRIS'])->name('qris.konfirmasi');
        // Midtrans Sandbox (S3-07): dicek berkala oleh browser, hanya membaca status
        Route::get('qris/status', [TransaksiController::class, 'cekStatusQRIS'])->name('qris.status');
        Route::post('batal', [TransaksiController::class, 'batalkanPembayaran'])->name('batal');

        // Struk digital (PembayaranView::tampilkanStruk); struk lama bisa dibuka Kasir dan Admin
        Route::get('{id}/struk', [TransaksiController::class, 'struk'])->whereNumber('id')->name('struk');
    });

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

        // Tutup Kasir (SCP-005 a–b, class diagram 4.5.2.5)
        Route::get('tutup-kasir', [TutupKasirController::class, 'index'])->name('tutup-kasir.index');
        Route::post('tutup-kasir', [TutupKasirController::class, 'simpan'])->name('tutup-kasir.simpan');

        // Pengeluaran Operasional (SCP-005 c): hanya form + simpan, sesuai class diagram 4.5.2.5
        Route::get('pengeluaran/create', [PengeluaranController::class, 'create'])->name('pengeluaran.create');
        Route::post('pengeluaran', [PengeluaranController::class, 'store'])->name('pengeluaran.store');

        // Laporan Laba Rugi (SCP-005 e): {periode} = harian | mingguan | bulanan, ?tanggal=Y-m-d
        Route::get('laporan/laba-rugi/{periode?}', [LaporanController::class, 'labaRugi'])
            ->where('periode', '[a-z]+')
            ->name('laporan.laba-rugi');
        // Ekspor PDF (SCP-005 f), parameter sama dengan halaman laporan
        Route::get('laporan/laba-rugi/{periode}/pdf', [LaporanController::class, 'eksporPDF'])
            ->where('periode', '[a-z]+')
            ->name('laporan.ekspor-pdf');
    });
});
