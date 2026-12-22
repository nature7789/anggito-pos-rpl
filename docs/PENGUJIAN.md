# PENGUJIAN — Spera POS

Dokumen hasil pengujian per sprint: white box (feature test + basis path), black box
(skenario sesuai SRS Bab 6), dan panduan uji manual di browser.
Ringkasan hasil dicatat di `docs/PROGRESS.md`.

---

## Sprint 1 — SCP-001 Autentikasi Sistem dan SCP-003 Mengelola Data Menu

Tanggal uji otomatis: 2026-12-16 · Branch: `sprint1-testing`
Lingkungan: PHP 8.3.30, Laravel 13, PHPUnit 12.5, database uji SQLite `:memory:`

### 1. White box

#### 1.1 Hasil `php artisan test`

```
OK (98 tests, 394 assertions)
```

| File test | Jumlah test | Yang diuji |
|---|---|---|
| `tests/Feature/AuthTest.php` | 27 | Login, validasi, blokir 3x/5 menit, logout, middleware role, dashboard |
| `tests/Feature/UserModelTest.php` | 4 | `cariByUsername()`, `verifikasiPassword()`, `getRole()` |
| `tests/Feature/MenuTest.php` | 42 | Daftar, tambah, ubah, hapus menu, validasi SRS 6.2 c, hak akses, otomatis Hidden |
| `tests/Feature/MenuModelTest.php` | 6 | `getAll()`, `getMenuAktif()`, `cariById()`, `setStatus()`, `KategoriMenu::getAll()`, `cekMenuDipakai()` |
| `tests/Feature/LayoutKomponenTest.php` | 13 | Sidebar per role, halaman 403, komponen button, badge, input, select, toast, modal |
| `tests/Feature/DatabaseSeederTest.php` | 5 | Akun, password hash, kategori, menu awal |
| `tests/Unit/ExampleTest.php` | 1 | Bawaan Laravel |
| **Jumlah** | **98** | **394 assertions, semua lulus** |

Jumlah test MenuTest sudah termasuk data provider: 12 kasus input tidak valid dan 3 kasus
gambar tidak valid, masing-masing dihitung satu test.

Daftar nama test yang mudah dibaca: `php artisan test --testdox`.

#### 1.2 Basis path testing

Cara menghitung cyclomatic complexity V(G) (McCabe):

- **V(G) = E − N + 2**, dengan E = jumlah edge (panah) dan N = jumlah node pada flow graph; atau
- **V(G) = P + 1**, dengan P = jumlah predicate node (titik keputusan ya/tidak).

V(G) adalah jumlah **jalur independen** minimal yang harus diuji agar setiap pernyataan dan
setiap cabang dijalankan paling sedikit satu kali.

Catatan: `$request->validate()` dan `Menu::cariById()` (findOrFail) dihitung sebagai titik
keputusan, karena keduanya punya cabang tersembunyi: jika gagal, Laravel menghentikan fungsi dan
mengembalikan pesan validasi atau halaman 404.

##### a. `AuthController::login()`

Flow graph:

```
                  (1) validate input
                   │ gagal        │ lolos
                   ▼              ▼
          (2) kembali +     (3) cekBlokirLogin?
          pesan validasi     │ ya          │ tidak
                   │         ▼             ▼
                   │  (4) pesan blokir  (5) validasiKredensial?
                   │         │           │ benar        │ salah
                   │         │           ▼              │
                   │         │     (6) role cocok?      │
                   │         │      │ ya      │ tidak   │
                   │         │      ▼         ▼         ▼
                   │         │  (7) login,  (8) catatPercobaanGagal
                   │         │  regenerate,        │
                   │         │  arahkanByRole      ▼
                   │         │      │       (9) cekBlokirLogin?
                   │         │      │        │ ya         │ tidak
                   │         │      │        ▼            ▼
                   │         │      │  (10) pesan     (11) "Username atau
                   │         │      │       blokir          password salah"
                   ▼         ▼      ▼        ▼            ▼
                  └──────────────── (12) selesai ─────────┘
```

| Besaran | Nilai |
|---|---|
| Node (N) | 12 |
| Edge (E) | 16: 1-2, 1-3, 2-12, 3-4, 3-5, 4-12, 5-6, 5-8, 6-7, 6-8, 7-12, 8-9, 9-10, 9-11, 10-12, 11-12 |
| Predicate node (P) | 5: node 1, 3, 5, 6, 9 |
| **V(G)** | **E − N + 2 = 16 − 12 + 2 = 6** · **P + 1 = 5 + 1 = 6** |

| Jalur | Urutan node | Kondisi | Hasil yang diharapkan | Test yang membuktikan | Status |
|---|---|---|---|---|---|
| 1 | 1-2-12 | Username/password/role kosong | "Username dan password wajib diisi" / "Role wajib dipilih" | `test_username_dan_password_kosong_menampilkan_pesan_wajib_diisi`, `test_role_tidak_dipilih_menampilkan_pesan_role_wajib_dipilih` | Lulus |
| 2 | 1-3-4-12 | Akun sedang diblokir | "Akun diblokir sementara, coba lagi dalam 5 menit" | `test_saat_terblokir_password_benar_tetap_ditolak` | Lulus |
| 3 | 1-3-5-6-7-12 | Kredensial dan role benar | Masuk ke dashboard sesuai role | `test_admin_berhasil_login_dan_diarahkan_ke_dashboard_admin`, `test_kasir_berhasil_login_dan_diarahkan_ke_dashboard_kasir` | Lulus |
| 4 | 1-3-5-6-8-9-11-12 | Kredensial benar, role tidak cocok | "Username atau password salah" | `test_role_tidak_cocok_dianggap_login_gagal` | Lulus |
| 5 | 1-3-5-8-9-11-12 | Password salah (kegagalan ke-1/ke-2) | "Username atau password salah" | `test_password_salah_menampilkan_pesan_username_atau_password_salah` | Lulus |
| 6 | 1-3-5-8-9-10-12 | Kegagalan ke-3 berturut-turut | "Akun diblokir sementara, coba lagi dalam 5 menit" | `test_kegagalan_ketiga_memblokir_dan_menampilkan_pesan_blokir` | Lulus |

##### b. `MenuController::destroy(id)`

Flow graph:

```
            (1) Menu::cariById(id)
             │ tidak ada      │ ada
             ▼                ▼
        (2) 404       (3) cekRiwayatTransaksi(id)?
             │            │ ya                    │ tidak
             │            ▼                       ▼
             │   (4) ubahStatusHidden(id)   (5) menu->hapus()
             │       toast peringatan           "Menu berhasil dihapus"
             ▼            ▼                       ▼
            └──────────── (6) selesai ───────────┘
```

| Besaran | Nilai |
|---|---|
| Node (N) | 6 |
| Edge (E) | 7: 1-2, 1-3, 2-6, 3-4, 3-5, 4-6, 5-6 |
| Predicate node (P) | 2: node 1, 3 |
| **V(G)** | **E − N + 2 = 7 − 6 + 2 = 3** · **P + 1 = 2 + 1 = 3** |

| Jalur | Urutan node | Kondisi | Hasil yang diharapkan | Test yang membuktikan | Status |
|---|---|---|---|---|---|
| 1 | 1-2-6 | id tidak ada | 404 | `test_hapus_menu_yang_tidak_ada_menghasilkan_404` | Lulus |
| 2 | 1-3-4-6 | Menu ada di `detail_transaksi` | Status Hidden, data dan gambar tetap ada, "Menu tidak dapat dihapus karena masih ada di riwayat transaksi. Status menu diubah menjadi 'Hidden'." | `test_hapus_menu_yang_punya_riwayat_transaksi_mengubah_status_menjadi_hidden` | Lulus |
| 3 | 1-3-5-6 | Menu belum pernah terjual | Data dan file gambar terhapus, "Menu berhasil dihapus" | `test_hapus_menu_tanpa_riwayat_menghapus_data_dan_gambar` | Lulus |

Test tambahan `test_hapus_menu_tanpa_gambar_berhasil` menguji cabang di dalam `Menu::hapus()`
(menu tanpa file gambar).

---

### 2. Black box

Keterangan kolom **Cara uji**:
- **Otomatis**: dibuktikan feature test.
- **Manual**: diuji di browser.
- **Otomatis + Manual**: keduanya.

Kolom **Hasil aktual** diisi dari hasil test. Bagian manual diisi setelah uji di browser.

Data akun uji (seeder): `admin` / `Admin#123` / Admin/Pemilik · `kasir1` / `Kasir#123` / Kasir.

#### 2.1 SCP-001 Login (SRS 4.1 SCP-001, 4.3.1, 5.1.3 a–d, 6.1 a, 6.2 a)

| Kode | Skenario | Data uji | Hasil yang diharapkan | Cara uji | Test otomatis | Hasil aktual | Status |
|---|---|---|---|---|---|---|---|
| BB-L01 | Membuka halaman login | Buka `/login` | Tampil input Username, Password, pilihan Role "Kasir" / "Admin/Pemilik" (belum ada yang terpilih) | Otomatis + Manual | `test_halaman_login_menampilkan_username_password_dan_pilihan_role` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-L02 | Login Admin benar | admin / Admin#123 / Admin/Pemilik | Masuk ke Dashboard Admin, "Selamat datang, Administrator" | Otomatis + Manual | `test_admin_berhasil_login_dan_diarahkan_ke_dashboard_admin`, `test_dashboard_admin_menampilkan_sambutan_dan_menu_admin` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-L03 | Login Kasir benar | kasir1 / Kasir#123 / Kasir | Masuk ke Dashboard Kasir | Otomatis + Manual | `test_kasir_berhasil_login_dan_diarahkan_ke_dashboard_kasir`, `test_dashboard_kasir_menampilkan_sambutan_kasir` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-L04 | Username dan password kosong | (kosong) / (kosong) / Kasir | "Username dan password wajib diisi" | Otomatis + Manual | `test_username_dan_password_kosong_menampilkan_pesan_wajib_diisi` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-L05 | Role tidak dipilih | admin / Admin#123 / (tidak dipilih) | "Role wajib dipilih" | Otomatis + Manual | `test_role_tidak_dipilih_menampilkan_pesan_role_wajib_dipilih`, `test_role_di_luar_pilihan_ditolak` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-L06 | Password salah | admin / Salah#123 / Admin/Pemilik | "Username atau password salah"; username dan role tetap terisi, password kosong | Otomatis + Manual | `test_password_salah_menampilkan_pesan_username_atau_password_salah`, `test_input_username_dan_role_tetap_terisi_setelah_gagal_tetapi_password_tidak` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-L07 | Username tidak terdaftar | tidakada / Admin#123 / Admin/Pemilik | "Username atau password salah" | Otomatis + Manual | `test_username_tidak_terdaftar_menampilkan_pesan_yang_sama` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-L08 | Role tidak cocok dengan akun | admin / Admin#123 / Kasir | "Username atau password salah" | Otomatis + Manual | `test_role_tidak_cocok_dianggap_login_gagal` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-L09 | Gagal 3 kali berturut-turut | kasir1 / Salah#1, Salah#2, Salah#3 / Kasir | Percobaan ke-3: "Akun diblokir sementara, coba lagi dalam 5 menit"; username lain tidak ikut terblokir; "KASIR1" tetap terblokir | Otomatis + Manual | `test_kegagalan_ketiga_memblokir_dan_menampilkan_pesan_blokir`, `test_blokir_hanya_berlaku_untuk_username_yang_gagal`, `test_blokir_tidak_bisa_diakali_dengan_huruf_besar` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-L10 | Login dengan password benar saat terblokir | kasir1 / Kasir#123 / Kasir (setelah BB-L09) | Tetap "Akun diblokir sementara, coba lagi dalam 5 menit" | Otomatis + Manual | `test_saat_terblokir_password_benar_tetap_ditolak` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-L11 | Login setelah 5 menit | kasir1 / Kasir#123 / Kasir (5 menit setelah BB-L09) | Berhasil masuk ke Dashboard Kasir | Otomatis + Manual | `test_setelah_5_menit_bisa_login_kembali`, `test_blokir_5_menit_dihitung_dari_kegagalan_ketiga` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-L12 | Login berhasil mengosongkan hitungan gagal | 2× gagal → login benar → logout → 2× gagal | Belum terblokir (hitungan mulai dari 0) | Otomatis | `test_login_berhasil_mengosongkan_hitungan_gagal` | Sesuai | Lulus |
| BB-L13 | Logout | Klik Logout di sidebar, lalu tombol Back browser | Kembali ke halaman login; Back tidak membuka dashboard (diarahkan ke login) | Otomatis + Manual | `test_logout_mengakhiri_session_dan_kembali_ke_login`, `test_tamu_tidak_bisa_memanggil_logout` | Otomatis: sesuai. Manual (tombol Back): belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-L14 | Tamu membuka halaman yang wajib login | Tanpa login buka `/`, `/admin/dashboard`, `/admin/menu` | Diarahkan ke halaman login | Otomatis + Manual | `test_halaman_utama_diarahkan_ke_login`, `test_tamu_yang_membuka_dashboard_diarahkan_ke_login`, `MenuTest::test_tamu_diarahkan_ke_login` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-L15 | Kasir membuka halaman Admin | Login kasir1, buka `/admin/dashboard` dan `/admin/menu` | Halaman 403 "Akses Ditolak" dengan tombol "Kembali ke Dashboard" | Otomatis + Manual | `test_kasir_yang_membuka_dashboard_admin_mendapat_403`, `MenuTest::test_kasir_mendapat_403_di_semua_halaman_menu`, `LayoutKomponenTest::test_halaman_403_menampilkan_akses_ditolak_dan_tautan_dashboard_sesuai_role` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-L16 | Pengguna yang sudah login membuka `/login` | Login admin, buka `/login` | Diarahkan ke Dashboard Admin | Otomatis + Manual | `test_pengguna_yang_sudah_login_dan_membuka_login_diarahkan_ke_dashboardnya` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-L17 | Password tersimpan dalam bentuk hash | Lihat tabel `users` di phpMyAdmin | Kolom password berisi hash bcrypt (`$2y$...`), bukan teks asli | Otomatis + Manual | `DatabaseSeederTest::test_password_seeder_tersimpan_dalam_bentuk_hash` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-L18 | Tampil/sembunyi password | Ketik password, klik ikon mata dua kali | Password terlihat, lalu tersembunyi lagi | Manual | — | Belum diuji manual | Belum diuji manual |
| BB-L19 | Form dikirim tanpa token CSRF | Hapus input `_token` lewat DevTools, lalu klik Login | Halaman 419 "Page Expired", tidak login | Manual | — (pengecekan CSRF dimatikan Laravel saat test) | Belum diuji manual | Belum diuji manual |
| BB-L20 | Session dibuat ulang setelah login | Cookie session lama dikirim saat login | Login gagal: ID session tetap; login berhasil: ID session baru | Otomatis | `test_login_berhasil_membuat_ulang_id_session` | Sesuai | Lulus |

#### 2.2 SCP-003 Kelola Data Menu (SRS 4.1 SCP-003, 4.3.3, 4.6.3, 5.1.1 b, 5.1.3 e, 6.1 c, 6.2 c)

Semua skenario dijalankan sebagai Admin (`admin` / `Admin#123`).

| Kode | Skenario | Data uji | Hasil yang diharapkan | Cara uji | Test otomatis | Hasil aktual | Status |
|---|---|---|---|---|---|---|---|
| BB-M01 | Membuka Kelola Data Menu | Sidebar → Kelola Data Menu | Tabel berisi Gambar (thumbnail/placeholder), Nama Menu, Kategori, Harga "Rp 15.000", Status (badge Aktif/Hidden), Aksi; tombol Tambah Menu | Otomatis + Manual | `test_daftar_menu_menampilkan_data_menu`, `test_daftar_menu_memakai_placeholder_jika_tanpa_gambar_dan_thumbnail_jika_ada`, `test_daftar_menu_kosong_menampilkan_belum_ada_menu`, `test_dashboard_admin_menampilkan_tautan_kelola_data_menu` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M02 | Tambah menu valid (JPG) | Kopi Uji / Kopi / 20000 / `uji.jpg` (< 2 MB) / Aktif | "Menu berhasil ditambahkan"; menu tampil dengan thumbnail | Otomatis + Manual | `test_form_tambah_menampilkan_input_dan_pilihan_kategori`, `test_tambah_menu_berhasil_menyimpan_data_dan_gambar` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M03 | Tambah menu PNG dengan status Hidden | Teh Uji / Non-Kopi / 12000 / `uji.png` / Hidden | "Menu berhasil ditambahkan"; badge Hidden | Otomatis + Manual | `test_tambah_menu_png_dan_status_hidden_berhasil` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M04 | Nama menu kosong | (kosong) / Kopi / 20000 / `uji.jpg` / Aktif | "Nama menu wajib diisi" | Otomatis + Manual | `test_tambah_menu_dengan_input_tidak_valid_ditolak` (nama kosong) | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M05 | Nama menu lebih dari 50 karakter | 51 karakter | "Nama menu maksimal 50 karakter" | Otomatis | `test_tambah_menu_dengan_input_tidak_valid_ditolak` (nama lebih dari 50 karakter) | Sesuai (di browser, input dibatasi `maxlength` 50) | Lulus |
| BB-M06 | Nama menu sudah ada | Americano / Kopi / 20000 / `uji.jpg` / Aktif | "Nama menu sudah digunakan" | Otomatis + Manual | `test_nama_menu_yang_sudah_ada_ditolak` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M07 | Kategori tidak dipilih | Kopi Uji 2 / (Pilih kategori) / 20000 / `uji.jpg` / Aktif | "Kategori wajib dipilih" | Otomatis + Manual | `test_tambah_menu_dengan_input_tidak_valid_ditolak` (kategori kosong, kategori tidak ada) | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M08 | Harga tidak valid | kosong, 0, −5000, huruf, 12.5, 4294967296 | "Harga harus berupa angka positif" | Otomatis | `test_tambah_menu_dengan_input_tidak_valid_ditolak` (harga kosong, nol, negatif, huruf, desimal, melebihi batas kolom), `test_ubah_menu_dengan_harga_tidak_valid_ditolak` | Sesuai (di browser, input number menahan nilai < 1 dan desimal) | Lulus |
| BB-M09 | Gambar tidak diunggah saat tambah | Kopi Uji 2 / Kopi / 20000 / (tanpa gambar) / Aktif | "Gambar wajib diunggah" | Otomatis + Manual | `test_gambar_wajib_saat_tambah` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M10 | Format gambar salah | `uji.pdf`, `uji.gif` | "Format gambar harus JPG/PNG maksimal 2 MB" | Otomatis + Manual | `test_gambar_format_atau_ukuran_salah_ditolak` (PDF, GIF) | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M11 | Ukuran gambar lebih dari 2 MB | `besar.jpg` (> 2 MB) | "Format gambar harus JPG/PNG maksimal 2 MB" | Otomatis + Manual | `test_gambar_format_atau_ukuran_salah_ditolak` (lebih dari 2 MB) | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M12 | Ukuran gambar tepat 2 MB | File 2048 KB | Diterima, menu tersimpan | Otomatis | `test_gambar_tepat_2_mb_diterima` | Sesuai | Lulus |
| BB-M13 | Isian tetap ada setelah error | Isi semua, kosongkan nama, Simpan | Kategori, harga, status tetap terisi | Otomatis + Manual | `test_input_lama_tetap_terisi_setelah_validasi_gagal` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M14 | Ubah data menu | Kopi Uji: harga 20000 → 22000 | Form terisi data lama; "Menu berhasil diupdate"; harga "Rp 22.000" | Otomatis + Manual | `test_form_ubah_terisi_data_lama`, `test_ubah_menu_tanpa_gambar_baru_mempertahankan_gambar_lama` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M15 | Ubah tanpa mengganti gambar | Kopi Uji, gambar tidak dipilih | Gambar lama tetap tampil | Otomatis + Manual | `test_ubah_menu_tanpa_gambar_baru_mempertahankan_gambar_lama` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M16 | Ubah dengan gambar baru | Kopi Uji, pilih `uji.png` | Pratinjau berganti; setelah simpan thumbnail baru tampil | Otomatis + Manual | `test_ubah_menu_dengan_gambar_baru_menghapus_file_lama` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M17 | Ubah status ke Hidden | Kopi Uji, status Hidden | Badge berubah menjadi Hidden, menu tetap ada di daftar | Otomatis + Manual | `test_ubah_status_menu_menjadi_hidden` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M18 | Ubah nama menjadi nama menu lain | Kopi Uji → Americano | "Nama menu sudah digunakan" (nama sendiri tetap boleh) | Otomatis + Manual | `test_ubah_menu_boleh_memakai_nama_sendiri_tetapi_tidak_nama_menu_lain` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M19 | Konfirmasi hapus | Klik ikon Hapus, lalu Batal | Modal "Hapus Menu" / "Yakin ingin menghapus menu ini?"; Batal menutup modal tanpa menghapus | Otomatis + Manual | `test_tombol_hapus_terhubung_ke_modal_dan_form_delete`, `LayoutKomponenTest::test_modal_konfirmasi_hapus_berisi_teks_srs_csrf_dan_method_delete` | Otomatis: sesuai. Manual: belum diuji manual (pernah dicek saat perbaikan temuan No 36) | Lulus (otomatis); manual menyusul |
| BB-M20 | Hapus menu tanpa riwayat transaksi | Teh Uji → Hapus → Hapus | "Menu berhasil dihapus"; menu hilang dari daftar | Otomatis + Manual | `test_hapus_menu_tanpa_riwayat_menghapus_data_dan_gambar`, `test_hapus_menu_tanpa_gambar_berhasil` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M21 | Hapus menu yang punya riwayat transaksi | Kopi Uji + data dummy transaksi (lihat 3.4) → Hapus → Hapus | Toast peringatan "Menu tidak dapat dihapus karena masih ada di riwayat transaksi. Status menu diubah menjadi 'Hidden'."; menu tetap ada dengan badge Hidden | Otomatis + Manual | `test_hapus_menu_yang_punya_riwayat_transaksi_mengubah_status_menjadi_hidden`, `test_pesan_hidden_tampil_sebagai_toast_peringatan` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M22 | Membuka menu yang tidak ada | `/admin/menu/999/edit` | Halaman 404 | Otomatis + Manual | `test_ubah_menu_yang_tidak_ada_menghasilkan_404`, `test_hapus_menu_yang_tidak_ada_menghasilkan_404` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M23 | Nama menu berisi kode HTML | `<script>alert(1)</script>` | Tersimpan dan tampil sebagai teks biasa, tidak muncul pop-up | Otomatis + Manual | `test_nama_menu_berisi_kode_html_tampil_sebagai_teks` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-M24 | Klik Simpan dua kali cepat | Form tambah valid, klik Simpan 2× cepat | Tombol nonaktif setelah klik pertama; hanya 1 menu tersimpan | Manual | — | Belum diuji manual | Belum diuji manual |

#### 2.3 Non-fungsional (PRD 7)

| Kode | Skenario | Cara mengukur | Hasil yang diharapkan | Cara uji | Test otomatis | Hasil aktual | Status |
|---|---|---|---|---|---|---|---|
| BB-N01 | Waktu muat halaman | DevTools → Network, kolom "Load" untuk login, dashboard, Kelola Data Menu | ≤ 1,5 detik | Manual | — | Belum diuji manual | Belum diuji manual |
| BB-N02 | Notifikasi toast | Simpan menu, amati toast | Toast di pojok kanan atas, hilang setelah ±4 detik atau saat X diklik | Otomatis + Manual | `LayoutKomponenTest::test_toast_menampilkan_pesan_session_sukses_error_dan_peringatan` (isi pesan) | Otomatis: isi pesan sesuai. Manual (posisi, waktu): belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-N03 | Tampilan tablet | DevTools → Toggle device, lebar 768–1279 px | Sidebar menyempit menjadi ikon, tabel tetap terbaca | Manual | — | Belum diuji manual | Belum diuji manual |

#### 2.4 Ringkasan black box Sprint 1

| Fitur | Jumlah skenario | Otomatis saja | Otomatis + Manual | Manual saja | Lulus otomatis | Menunggu uji manual |
|---|---|---|---|---|---|---|
| SCP-001 Login | 20 | 2 | 16 | 2 | 18 | 18 |
| SCP-003 Kelola Data Menu | 24 | 3 | 20 | 1 | 23 | 21 |
| Non-fungsional | 3 | 0 | 1 | 2 | 1 | 3 |
| **Jumlah** | **47** | **5** | **37** | **5** | **42** | **42** |

---

### 3. Panduan uji manual (untuk Ridho)

#### 3.1 Persiapan
1. Laragon menyala (Apache dan MySQL). Data awal sudah ada dari `db:seed` (S1-02).
2. Jalankan `php artisan serve`, buka `http://127.0.0.1:8000` di Chrome.
   Hasil `npm run build` dari S1-05 sudah ada di `public/build`.
3. Siapkan 5 file uji dalam satu folder:
   - `uji.jpg` (< 2 MB)
   - `uji.png` (< 2 MB)
   - `uji.pdf`
   - `uji.gif`
   - `besar.jpg` (> 2 MB)
4. Buka DevTools (F12) untuk BB-L19, BB-N01, dan BB-N03.

#### 3.2 Urutan uji
Menu diuji lebih dulu, karena BB-L09 memblokir akun `kasir1` selama 5 menit.

1. **Akses tanpa login:** BB-L14.
2. **Login Admin:** BB-L01, BB-L18, BB-L02, BB-L16, BB-L13 (logout lalu Back), kemudian login Admin lagi.
3. **Kelola Data Menu:**
   1. BB-M01.
   2. BB-M02 (buat "Kopi Uji") dan BB-M03 (buat "Teh Uji").
   3. BB-M04 sampai BB-M11 dan BB-M13 di form Tambah Menu.
   4. BB-M14 sampai BB-M18 pada "Kopi Uji". Setelah BB-M17, kembalikan status ke Aktif.
   5. BB-M19, lalu BB-M20 pada "Teh Uji".
   6. Masukkan data dummy (3.4), lalu BB-M21 pada "Kopi Uji".
   7. BB-M22, BB-M23 (setelah itu hapus menu tersebut), BB-M24 (hapus menu duplikat jika ada).
4. **Non-fungsional:** BB-N01, BB-N02, BB-N03.
5. **CSRF:** BB-L19 di halaman login. Setelah itu muat ulang halaman.
6. **Login Kasir:** BB-L03, BB-L15, logout.
7. **Login gagal dan blokir:**
   1. BB-L04 sampai BB-L08 memakai akun `admin`. Login benar di antara percobaan supaya `admin` tidak terblokir.
   2. BB-L09 dan BB-L10 memakai `kasir1`.
   3. Tunggu 5 menit, lalu BB-L11.
8. **phpMyAdmin:** BB-L17.

#### 3.3 Menguji validasi server lewat DevTools (opsional)
BB-M05 dan BB-M08 sudah dibuktikan feature test. Untuk membuktikannya juga di browser:
1. Klik kanan input → Inspect.
2. Hapus atribut `maxlength="50"` (nama menu), atau `min="1"` dan `step="1"` (harga).
3. Isi nilai yang salah, lalu klik Simpan. Pesan server harus muncul.

#### 3.4 Data dummy riwayat transaksi untuk BB-M21
Halaman transaksi baru dibuat di Sprint 2. Jalankan SQL berikut di phpMyAdmin
(database `db_pos_rpl` → tab SQL), sesudah "Kopi Uji" dibuat:

```sql
INSERT INTO transaksi (id_user, tanggal, total, metode_pembayaran, created_at, updated_at)
SELECT u.id_user, NOW(), m.harga, 'Tunai', NOW(), NOW()
FROM users u, menu m
WHERE u.username = 'kasir1' AND m.nama_menu = 'Kopi Uji';

INSERT INTO detail_transaksi (id_transaksi, id_menu, jumlah, harga, subtotal, catatan, created_at, updated_at)
SELECT LAST_INSERT_ID(), m.id_menu, 1, m.harga, m.harga, 'Data uji BB-M21', NOW(), NOW()
FROM menu m
WHERE m.nama_menu = 'Kopi Uji';
```

Kedua perintah harus dijalankan sekaligus dalam satu kotak SQL, supaya `LAST_INSERT_ID()`
membaca transaksi yang baru dibuat.

#### 3.5 Membersihkan data uji
Setelah semua skenario selesai, jalankan di phpMyAdmin:

```sql
DELETE FROM transaksi
WHERE id_transaksi IN (SELECT id_transaksi FROM detail_transaksi WHERE catatan = 'Data uji BB-M21');
```

Baris `detail_transaksi` ikut terhapus (on delete cascade). Setelah itu "Kopi Uji" bisa
dihapus lewat halaman Kelola Data Menu dengan hasil "Menu berhasil dihapus".
Jangan memakai `migrate:fresh`.

#### 3.6 Screenshot yang diambil
- Hasil `php artisan test --testdox`
- BB-L01, BB-L04, BB-L05, BB-L06, BB-L09, BB-L15 (403), BB-L17 (hash di phpMyAdmin), BB-L19 (419)
- BB-M01, BB-M02 (toast), BB-M04/BB-M09/BB-M10 (pesan validasi), BB-M14 (form ubah + toast),
  BB-M19 (modal), BB-M20 (toast), BB-M21 (toast peringatan + badge Hidden), BB-M23
- BB-N01 (tab Network), BB-N03 (tampilan tablet)

Setelah uji manual, isi kolom **Hasil aktual** dan **Status**
(`Lulus` / `Gagal` + keterangan). Temuan gagal dicatat di catatan deviasi/temuan `PROGRESS.md`.

---

## Sprint 2 — SCP-004 Mengelola Data Bahan Baku & Resep dan SCP-002 Mengelola Transaksi Penjualan

Tanggal uji otomatis: 2026-12-16 · Branch: `sprint2-testing`
Lingkungan: PHP 8.3.30, Laravel 13, PHPUnit 12.5, database uji SQLite `:memory:`

### 1. White box

#### 1.1 Hasil `php artisan test`

```
OK (283 tests, 1162 assertions)
```

| File test | Jumlah test | Yang diuji |
|---|---|---|
| `tests/Feature/AuthTest.php` | 27 | Sprint 1 (tetap lulus) |
| `tests/Feature/UserModelTest.php` | 4 | Sprint 1 (tetap lulus) |
| `tests/Feature/MenuTest.php` | 42 | Sprint 1 (tetap lulus) |
| `tests/Feature/MenuModelTest.php` | 6 | Sprint 1 (tetap lulus) |
| `tests/Feature/LayoutKomponenTest.php` | 13 | Sprint 1 (tetap lulus) |
| `tests/Feature/BahanBakuTest.php` | 43 | Daftar bahan, penanda menipis, tambah, ubah/restock, validasi SRS 6.2 d, hapus dengan cek resep, hak akses, kode HTML |
| `tests/Feature/BahanBakuModelTest.php` | 9 | `getAll()`, `isStokMenipis()`, `simpan()`/`ubah()`/`hapus()`, `Resep::getByBahan()` |
| `tests/Feature/ResepTest.php` | 34 | Mapping Resep, buat/ubah/hapus resep, validasi baris, bahan dobel, hak akses |
| `tests/Feature/ResepModelTest.php` | 3 | `simpan()`/`ubah()`/`hapus()`, `getByMenu()`, `Menu::getMenuTanpaResep()` |
| `tests/Feature/TransaksiTest.php` | 40 | Halaman POS, label "Habis", keranjang + catatan, jumlah, tombol − / +, hapus item, menu Hidden |
| `tests/Feature/ValidasiStokTest.php` | 10 | `validasiStok()` (basis path), `kurangiStok()` |
| `tests/Feature/PembayaranTest.php` | 33 | Tunai, QRIS, Batal, simpan transaksi + rollback, struk, `simpanTransaksi()` (basis path) |
| `tests/Feature/TransaksiModelTest.php` | 9 | `BahanBaku::cekStok()`/`kurangiStok()`, `DetailTransaksi::simpan()`, `Transaksi::cariById()`/`getDetail()` |
| `tests/Feature/DatabaseSeederTest.php` | 9 | Akun, kategori, menu, 12 bahan baku dan resep 8 menu dari data pemilik |
| `tests/Unit/ExampleTest.php` | 1 | Bawaan Laravel |
| **Jumlah** | **283** | **1162 assertions, semua lulus** |

Jumlah test sudah termasuk data provider (setiap kasus dihitung satu test).
Test baru di S2-03 untuk menutup celah basis path dan black box:
- `ValidasiStokTest::test_bahan_kedua_kurang_setelah_bahan_pertama_cukup`
- `ValidasiStokTest::test_bahan_menu_lain_yang_tidak_dipakai_menu_ini_diabaikan`
- `ValidasiStokTest::test_menu_lain_tanpa_resep_di_keranjang_tidak_menambah_kebutuhan`
- `PembayaranTest::test_simpan_transaksi_tanpa_metode_valid_ditolak`
- `BahanBakuTest::test_nama_bahan_berisi_kode_html_tampil_sebagai_teks`

#### 1.2 Basis path testing

Cara menghitung V(G) sama dengan Sprint 1 (1.2). Pada loop `foreach`, kondisi "masih ada elemen
berikutnya?" dihitung sebagai satu predicate node. Pemanggilan yang bisa menghentikan fungsi
dengan exception (`abort_unless()`, `validasiKeranjang()`) dihitung sebagai titik keputusan,
seperti `validate()` di Sprint 1.

##### a. `ValidasiStokController::validasiStok(idMenu, qty)`

Fungsi ini memeriksa apakah menu bisa dibuat sebanyak `qty` porsi, dengan memperhitungkan bahan
yang sudah dipakai menu lain di keranjang.

Flow graph (node bernomor; edge dicantumkan di tabel):

```
 (1)  kebutuhan = hitungKebutuhanBahan(idMenu, qty); kosong?   ya → (2)   tidak → (3)
 (2)  return false (menu tanpa resep)                                   → (14)
 (3)  loop baris keranjang: masih ada baris?                    ya → (4)   tidak → (6)
 (4)  baris milik menu lain?                                    ya → (5)   tidak → (3)
 (5)  jumlahMenuLain[menu] += jumlah                                    → (3)
 (6)  loop jumlahMenuLain: masih ada menu lain?                 ya → (7)   tidak → (10)
 (7)  loop bahan menu lain: masih ada bahan?                    ya → (8)   tidak → (6)
 (8)  bahan itu juga dipakai menu ini?                          ya → (9)   tidak → (7)
 (9)  kebutuhan[bahan] += jumlah menu lain                              → (7)
 (10) loop kebutuhan: masih ada bahan?                          ya → (11)  tidak → (13)
 (11) cekKetersediaan(bahan, kebutuhan) cukup?                  ya → (10)  tidak → (12)
 (12) return false (bahanKurang = nama bahan)                           → (14)
 (13) return true                                                       → (14)
 (14) selesai
```

| Besaran | Nilai |
|---|---|
| Node (N) | 14 |
| Edge (E) | 21: 1-2, 1-3, 2-14, 3-4, 3-6, 4-5, 4-3, 5-3, 6-7, 6-10, 7-8, 7-6, 8-9, 8-7, 9-7, 10-11, 10-13, 11-10, 11-12, 12-14, 13-14 |
| Predicate node (P) | 8: node 1, 3, 4, 6, 7, 8, 10, 11 |
| **V(G)** | **E − N + 2 = 21 − 14 + 2 = 9** · **P + 1 = 8 + 1 = 9** |

Data uji: Biji Kopi 100 gram, Susu UHT 50; Americano = Biji Kopi 18; Aren Latte = Biji Kopi 18 +
Susu UHT 8,08 (urutan resep: Biji Kopi lalu Susu UHT).

| Jalur | Urutan node | Kondisi | Hasil yang diharapkan | Test yang membuktikan | Status |
|---|---|---|---|---|---|
| 1 | 1-2-14 | Menu belum memiliki resep | false, tanpa nama bahan (pesan "Menu [X] belum memiliki resep") | `test_menu_tanpa_resep_tidak_valid_tanpa_nama_bahan` | Lulus |
| 2 | 1-3-6-10-11-10-13-14 | Keranjang kosong, Americano 5 porsi (90 dari 100) | true | `test_batas_stok_tepat_cukup_dan_kurang` | Lulus |
| 3 | 1-3-6-10-11-12-14 | Keranjang kosong, Americano 6 porsi (108 dari 100) | false, bahan kurang "Biji Kopi" | `test_batas_stok_tepat_cukup_dan_kurang` | Lulus |
| 4 | 1-3-4-3-4-3-6-10-11-10-13-14 | Keranjang hanya berisi Americano (2 baris catatan), cek Americano 5 | true (baris menu yang sama tidak dihitung dua kali) | `test_jumlah_menu_itu_sendiri_di_keranjang_tidak_dihitung_dua_kali` | Lulus |
| 5 | 1-3-4-5-3-6-7-8-9-7-6-10-11-10-11-10-13-14 | 4 Americano di keranjang (72 gram), cek Aren Latte 1 (kopi 90) | true | `test_kebutuhan_menu_lain_di_keranjang_ikut_dihitung` | Lulus |
| 6 | 1-3-4-5-3-6-7-8-9-7-6-10-11-12-14 | 4 Americano di keranjang, cek Aren Latte 2 (kopi 108) | false, "Biji Kopi" | `test_kebutuhan_menu_lain_di_keranjang_ikut_dihitung`, `test_beberapa_baris_menu_lain_dijumlahkan` | Lulus |
| 7 | 1-3-6-10-11-10-11-12-14 | Keranjang kosong, Susu UHT 8, Aren Latte 1: kopi cukup, susu 8,08 kurang | false, bahan kurang "Susu UHT" (loop berlanjut ke bahan ke-2) | `test_bahan_kedua_kurang_setelah_bahan_pertama_cukup` | Lulus |
| 8 | 1-3-4-5-3-6-7-8-9-7-8-7-6-10-11-10-13-14 | Aren Latte di keranjang (stok susu 0), cek Americano 4 | true (susu tidak dipakai Americano, diabaikan) | `test_bahan_menu_lain_yang_tidak_dipakai_menu_ini_diabaikan` | Lulus |
| 9 | 1-3-4-5-3-6-7-6-10-11-10-13-14 | Menu tanpa resep di keranjang, cek Americano 5 | true (menu tanpa resep tidak menambah kebutuhan) | `test_menu_lain_tanpa_resep_di_keranjang_tidak_menambah_kebutuhan` | Lulus |

Kesembilan jalur melewati semua 21 edge. Jalur 1-3-6-10-13 (loop kebutuhan 0 kali) **tidak
mungkin terjadi**, karena di node 1 kebutuhan sudah dipastikan tidak kosong.
Test pendukung: `test_stok_sama_dengan_kebutuhan_dianggap_cukup` (batas stok = kebutuhan dengan
takaran desimal, 8,08 × 3 = 24,24).

##### b. `TransaksiController::simpanTransaksi()`

Fungsi privat yang dipanggil `prosesTunai()` dan `konfirmasiQRIS()`. Node 3–9 berada di dalam
satu `DB::transaction`.

Flow graph:

```
 (1)  ambil keranjang + metode dari session; metode Tunai/QRIS?   ya → (3)   tidak → (2)
 (2)  abort 422                                                          → (11)
 (3)  mulai DB transaction; lockForUpdate baris bahan baku               → (4)
 (4)  validasiKeranjang() lolos (tidak kosong, menu Aktif, stok cukup)?  ya → (6)   tidak → (5)
 (5)  rollback; kembali ke POS dengan pesan; keranjang tetap             → (11)
 (6)  Transaksi::simpan(); ambil harga menu dari database                → (7)
 (7)  loop baris keranjang: masih ada baris?                      ya → (8)   tidak → (9)
 (8)  DetailTransaksi::simpan() (harga, jumlah, catatan, subtotal)       → (7)
 (9)  kurangiStok(idTransaksi); commit                                   → (10)
 (10) kosongkan keranjang dan metode; return transaksi                   → (11)
 (11) selesai
```

| Besaran | Nilai |
|---|---|
| Node (N) | 11 |
| Edge (E) | 13: 1-2, 1-3, 2-11, 3-4, 4-5, 4-6, 5-11, 6-7, 7-8, 8-7, 7-9, 9-10, 10-11 |
| Predicate node (P) | 3: node 1, 4, 7 |
| **V(G)** | **E − N + 2 = 13 − 11 + 2 = 4** · **P + 1 = 3 + 1 = 4** |

| Jalur | Urutan node | Kondisi | Hasil yang diharapkan | Test yang membuktikan | Status |
|---|---|---|---|---|---|
| 1 | 1-2-11 | Metode di session bukan Tunai/QRIS ("Transfer") | 422; tidak ada transaksi, stok dan keranjang tetap | `test_simpan_transaksi_tanpa_metode_valid_ditolak` | Lulus |
| 2 | 1-3-4-5-11 | Stok Susu UHT turun setelah keranjang diisi | "Stok Susu UHT tidak mencukupi"; tidak ada baris `transaksi`/`detail_transaksi`, stok semua bahan tetap, keranjang tetap | `test_stok_habis_sebelum_bayar_membatalkan_semua` | Lulus |
| 3 | 1-3-4-6-7-8-7-9-10-11 | Keranjang 1 baris (Tunai uang pas / QRIS) | 1 transaksi + 1 detail, stok berkurang, keranjang kosong | `test_bayar_tunai_uang_pas`, `test_konfirmasi_qris_menyimpan_transaksi` | Lulus |
| 4 | 1-3-4-6-7-8-7-8-7-8-7-9-10-11 | Keranjang 3 baris (Aren Latte "Kurang gula", Aren Latte, Americano) | 1 transaksi + 3 detail dengan catatan masing-masing, total 72.000, stok berkurang sesuai resep | `test_bayar_tunai_menyimpan_transaksi_detail_dan_mengurangi_stok` | Lulus |

Jalur 1 tidak bisa dicapai lewat route: `prosesTunai()` selalu mengisi metode Tunai, dan
`konfirmasiQRIS()` sudah memeriksa metode QRIS sebelum memanggil `simpanTransaksi()`. Jalur ini
adalah pengaman, sehingga diuji langsung dengan `ReflectionMethod` (cara memanggil method privat
dalam white box testing).
Jalur 6-7-9 (loop 0 kali) **tidak mungkin terjadi**, karena `validasiKeranjang()` di node 4 sudah
menolak keranjang kosong.
Test pendukung: `test_harga_detail_diambil_dari_database_saat_disimpan`,
`test_stok_tepat_habis_boleh_disimpan_dan_menjadi_nol`, `test_menu_menjadi_hidden_sebelum_bayar_ditolak`.

---

### 2. Black box

Kolom sama dengan Sprint 1. Data awal dari seeder (data pemilik, PRD 3.11). Skenario SCP-004
dijalankan sebagai Admin (`admin` / `Admin#123`), SCP-002 sebagai Kasir (`kasir1` / `Kasir#123`)
kecuali disebutkan lain.

#### 2.5 SCP-004 Kelola Data Bahan Baku & Resep (SRS 4.1 SCP-004, 4.3.4, 4.6.4, 5.1.1 d, 6.1 d, 6.2 d)

| Kode | Skenario | Data uji | Hasil yang diharapkan | Cara uji | Test otomatis | Hasil aktual | Status |
|---|---|---|---|---|---|---|---|
| BB-B01 | Membuka Kelola Data Bahan Baku | Sidebar → Kelola Data Bahan Baku & Resep | Tabel Nama Bahan, Satuan, Stok, Stok Minimum, Harga Beli "Rp 150 / gram", Aksi; tombol "Mapping Resep" dan "+ Tambah Bahan Baku" | Otomatis + Manual | `test_daftar_menampilkan_bahan_baku_beserta_stok`, `test_sidebar_dan_dashboard_admin_menampilkan_tautan_bahan_baku`, `test_daftar_kosong_menampilkan_belum_ada_bahan_baku` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B02 | Penanda stok menipis | Bahan dengan stok ≤ stok minimum | Baris kuning + badge "Menipis"; bahan dengan stok cukup tanpa badge | Otomatis + Manual | `test_bahan_dengan_stok_kurang_atau_sama_dengan_minimum_ditandai_menipis`, `test_bahan_dengan_stok_cukup_tidak_ditandai_menipis`, `BahanBakuModelTest::test_is_stok_menipis` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B03 | Tambah bahan valid | Gula Uji / gram / 1000 / 200 / 20 | Toast "Data bahan baku berhasil disimpan"; bahan tampil di daftar | Otomatis + Manual | `test_tambah_bahan_baku_berhasil`, `test_peringatan_menipis_dan_notifikasi_sukses_tampil_sebagai_toast` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B04 | Tambah bahan dengan stok ≤ minimum | Es Uji / gram / 100 / 200 / 5 | Toast sukses + toast peringatan "Stok Es Uji menipis, segera belanja!" | Otomatis + Manual | `test_tambah_bahan_dengan_stok_di_bawah_minimum_menampilkan_peringatan_menipis`, `test_stok_sama_dengan_minimum_dianggap_menipis` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B05 | Nama bahan kosong / lebih dari 50 karakter | (kosong); 51 karakter | "Nama bahan wajib diisi"; "Nama bahan maksimal 50 karakter" | Otomatis + Manual | `test_tambah_bahan_dengan_input_tidak_valid_ditolak` (nama kosong, lebih dari 50 karakter) | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B06 | Nama bahan sudah ada | Biji Kopi | "Nama bahan sudah digunakan" | Otomatis + Manual | `test_nama_bahan_yang_sudah_ada_ditolak` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B07 | Satuan tidak dipilih | Gula Uji 2 / (Pilih satuan) | "Satuan wajib dipilih" | Otomatis + Manual | `test_tambah_bahan_dengan_input_tidak_valid_ditolak` (satuan kosong, di luar pilihan) | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B08 | Stok / stok minimum tidak valid | kosong, −1, huruf, 3 desimal, melebihi 99.999.999,99 | "Stok harus berupa angka positif" | Otomatis | `test_tambah_bahan_dengan_input_tidak_valid_ditolak` (kasus stok dan stok minimum) | Sesuai (di browser, input number menahan nilai negatif) | Lulus |
| BB-B09 | Stok 0 dan dua angka desimal | Stok 0; stok 12,55 | Diterima dan tersimpan | Otomatis | `test_stok_nol_dan_dua_angka_desimal_diterima` | Sesuai | Lulus |
| BB-B10 | Harga beli tidak valid | 0, −5, huruf, desimal, melebihi batas kolom | "Harga beli harus berupa angka positif" | Otomatis | `test_tambah_bahan_dengan_input_tidak_valid_ditolak` (kasus harga beli) | Sesuai | Lulus |
| BB-B11 | Isian tetap ada setelah error | Isi form, kosongkan nama, Simpan | Modal terbuka lagi dengan isian lama dan pesan di bawah input | Otomatis + Manual | `test_validasi_gagal_membuka_kembali_form_tambah_dengan_isian_lama`, `test_validasi_ubah_gagal_membuka_kembali_form_ubah` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B12 | Ubah bahan / restock | Gula Uji: stok 1000 → 3000, satuan gram → ml | Modal "Ubah Bahan Baku" terisi data lama; "Data bahan baku berhasil disimpan" | Otomatis + Manual | `test_ubah_bahan_baku_berhasil_termasuk_restock`, `test_ubah_satuan_diperbolehkan`, `test_ubah_boleh_memakai_nama_sendiri_tetapi_tidak_nama_bahan_lain` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B13 | Ubah stok menjadi ≤ minimum | Gula Uji stok → 100 | Toast peringatan "Stok Gula Uji menipis, segera belanja!" | Otomatis + Manual | `test_ubah_stok_menjadi_di_bawah_minimum_menampilkan_peringatan` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B14 | Hapus bahan yang tidak dipakai resep | Gula Uji → Hapus → Batal, lalu Hapus → Hapus | Modal "Hapus Bahan Baku" / "Yakin ingin menghapus bahan baku ini?"; Batal tidak menghapus; "Bahan baku berhasil dihapus" | Otomatis + Manual | `test_hapus_bahan_yang_tidak_dipakai_resep_berhasil`, `test_tombol_ubah_hapus_dan_form_berada_dalam_scope_alpine` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B15 | Hapus bahan yang dipakai resep | Sirup Strawberry → Hapus | Toast kuning "Bahan baku tidak dapat dihapus karena masih digunakan pada resep Bomberry, Pinky Latte, Sp Pure. Hapus resep terlebih dahulu."; bahan tetap ada | Otomatis + Manual | `test_hapus_bahan_yang_dipakai_resep_ditolak_dengan_nama_menu`, `test_pesan_hapus_ditolak_tampil_sebagai_toast_peringatan`, `BahanBakuModelTest::test_resep_get_by_bahan_mengembalikan_resep_beserta_menu` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B16 | Ubah/hapus bahan yang tidak ada | Kirim ke `/admin/bahan-baku/999` | Halaman 404 | Otomatis | `test_ubah_bahan_yang_tidak_ada_menghasilkan_404`, `test_hapus_bahan_yang_tidak_ada_menghasilkan_404` | Sesuai | Lulus |
| BB-B17 | Membuka Mapping Resep | Tombol "Mapping Resep" | Bagian "Menu Belum Memiliki Resep" (menu Hidden ikut dengan badge) dan "Resep Tersimpan" (bahan + takaran + satuan) | Otomatis + Manual | `test_halaman_mapping_resep_memisahkan_menu_tanpa_resep_dan_resep_tersimpan`, `test_halaman_mapping_resep_kosong`, `test_halaman_bahan_baku_memiliki_tombol_mapping_resep`, `ResepModelTest::test_get_menu_tanpa_resep_termasuk_menu_hidden_dan_urut_nama` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B18 | Buat resep valid | Menu baru "Kopi Uji": Biji Kopi 18, Cup 14 oz + Tutup Strawless 1 | "Resep berhasil disimpan"; Kopi Uji pindah ke Resep Tersimpan | Otomatis + Manual | `test_form_buat_resep_untuk_menu_tanpa_resep`, `test_simpan_resep_berhasil`, `test_simpan_resep_menampilkan_toast_dan_menu_pindah_ke_resep_tersimpan` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B19 | Resep tanpa baris bahan | Kirim form tanpa baris | "Resep minimal berisi satu bahan baku" | Otomatis | `test_resep_tanpa_baris_ditolak` | Sesuai (di browser, tombol Hapus baris nonaktif saat tinggal satu) | Lulus |
| BB-B20 | Takaran tidak valid | kosong, 0, −1, huruf, 3 desimal | "Takaran harus berupa angka positif" di bawah baris yang salah; baris lain tetap terisi | Otomatis + Manual | `test_takaran_tidak_valid_ditolak`, `test_takaran_batas_valid_diterima`, `test_validasi_gagal_mengisi_ulang_form_dengan_input_lama_dan_pesan_error` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B21 | Bahan dobel / bahan tidak ada | Biji Kopi dipilih di dua baris; id bahan 999 | "Bahan baku sudah ada di resep menu ini"; "Bahan baku tidak ditemukan" | Otomatis + Manual | `test_bahan_baku_ganda_dalam_satu_resep_ditolak`, `test_bahan_baku_tidak_ditemukan_ditolak` | Otomatis: sesuai. Manual (bahan dobel): belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B22 | Ubah resep | Kopi Uji: Biji Kopi 18 → 20, tambah Susu UHT 30, buang Cup | Form "Ubah Resep" terisi; "Resep berhasil diupdate"; resep menu lain tidak berubah | Otomatis + Manual | `test_form_ubah_resep_terisi_resep_tersimpan`, `test_ubah_resep_mengubah_menambah_dan_menghapus_baris`, `test_ubah_resep_tidak_menyentuh_resep_menu_lain`, `test_ubah_resep_gagal_validasi_tidak_mengubah_data`, `test_simpan_untuk_menu_yang_sudah_punya_resep_diperlakukan_sebagai_ubah` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B23 | Hapus resep | Kopi Uji → Hapus → Hapus | Modal "Hapus Resep" / "Yakin ingin menghapus resep menu ini?"; "Resep berhasil dihapus"; Kopi Uji kembali ke Menu Belum Memiliki Resep | Otomatis + Manual | `test_hapus_resep_menghapus_semua_baris_menu`, `test_menu_kembali_ke_daftar_tanpa_resep_setelah_resep_dihapus`, `test_tombol_hapus_resep_berada_dalam_scope_alpine`, `test_bahan_baku_bisa_dihapus_setelah_resepnya_dihapus` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B24 | Resep untuk menu yang tidak ada | `/admin/resep/create/999` | Halaman 404 | Otomatis | `test_form_resep_menu_tidak_ada_404`, `test_simpan_resep_untuk_menu_tidak_ada_404`, `test_ubah_resep_menu_tidak_ada_404`, `test_hapus_resep_yang_tidak_ada_404` | Sesuai | Lulus |
| BB-B25 | Hak akses | Tanpa login / login kasir1, buka `/admin/bahan-baku` dan `/admin/resep` | Tamu ke halaman login; Kasir mendapat 403 "Akses Ditolak" | Otomatis + Manual | `BahanBakuTest::test_tamu_diarahkan_ke_login`, `test_kasir_mendapat_403_di_semua_halaman_bahan_baku`, `ResepTest::test_tamu_diarahkan_ke_login`, `test_kasir_mendapat_403_di_semua_halaman_resep` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B26 | Data awal dari pemilik | phpMyAdmin: tabel `bahan_baku` dan `resep` | 12 bahan baku dan resep 8 menu sesuai PRD 3.11; takaran susu magic sudah diuraikan | Otomatis + Manual | `DatabaseSeederTest::test_seeder_membuat_dua_belas_bahan_baku_dari_data_pemilik`, `test_seeder_membuat_resep_untuk_kedelapan_menu`, `test_takaran_susu_magic_sudah_diuraikan_ke_bahan_mentah` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B27 | Nama bahan berisi kode HTML | `<script>alert(1)</script>`, stok di bawah minimum | Tampil sebagai teks di daftar dan toast peringatan, tidak muncul pop-up | Otomatis + Manual | `test_nama_bahan_berisi_kode_html_tampil_sebagai_teks` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-B28 | Klik Simpan dua kali cepat | Modal tambah bahan valid, klik Simpan 2× cepat | Tombol nonaktif setelah klik pertama; hanya 1 bahan tersimpan | Manual | — | Belum diuji manual | Belum diuji manual |

#### 2.6 SCP-002 Transaksi Penjualan (SRS 4.1 SCP-002, 4.3.2, 4.6.2, 5.1.1 b/e/f, 6.1 b, 6.2 b)

| Kode | Skenario | Data uji | Hasil yang diharapkan | Cara uji | Test otomatis | Hasil aktual | Status |
|---|---|---|---|---|---|---|---|
| BB-T01 | Membuka halaman POS | Login kasir1 → Transaksi Penjualan | Grid menu Aktif (gambar/placeholder, nama, harga); "Keranjang masih kosong"; tombol Bayar nonaktif | Otomatis + Manual | `test_kasir_dan_admin_bisa_membuka_halaman_transaksi`, `test_sidebar_dan_dashboard_memiliki_tautan_transaksi`, `test_grid_hanya_menampilkan_menu_aktif_dengan_harga`, `PembayaranTest::test_tombol_bayar_nonaktif_saat_keranjang_kosong` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-T02 | Admin bertransaksi | Login admin → Transaksi Penjualan, bayar 1 Americano | Halaman POS terbuka; transaksi tercatat atas nama Administrator | Otomatis + Manual | `test_kasir_dan_admin_bisa_membuka_halaman_transaksi`, `PembayaranTest::test_admin_bisa_membayar_dan_membuka_struk` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-T03 | Label "Habis" | Menu tanpa resep; menu yang bahannya habis | Kartu redup + badge "Habis", tidak bisa diklik; menu menjadi Habis saat keranjang menghabiskan stok | Otomatis + Manual | `test_menu_tanpa_resep_dan_menu_stok_kurang_diberi_label_habis`, `test_menu_menjadi_habis_ketika_keranjang_menghabiskan_stok`, `test_kartu_menu_dan_modal_tambah_berada_dalam_scope_alpine` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-T04 | Tambah ke keranjang | Aren Latte, jumlah 2 | Baris Aren Latte, subtotal Rp 38.000, total diperbarui; stok belum berkurang | Otomatis + Manual | `test_tambah_ke_keranjang_menyimpan_item_dan_menghitung_total`, `test_tambah_ke_keranjang_tidak_mengubah_stok` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-T05 | Catatan per item | Aren Latte "Kurang gula", lalu "kurang gula " (spasi), lalu tanpa catatan | "Kurang gula" dan "kurang gula " digabung (jumlah 2); tanpa catatan menjadi baris terpisah | Otomatis + Manual | `test_menu_dan_catatan_sama_digabung_catatan_berbeda_jadi_baris_terpisah`, `test_tanpa_catatan_digabung_dan_terpisah_dari_baris_bercatatan`, `test_catatan_dibandingkan_tanpa_spasi_tepi_dan_huruf_besar_kecil` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-T06 | Jumlah tidak valid | 0, −1, huruf, desimal, kosong; 100 | "Jumlah minimal 1"; "Jumlah maksimal 99"; modal Tambah Pesanan terbuka lagi | Otomatis | `test_jumlah_tidak_valid_ditolak`, `test_validasi_gagal_membuka_kembali_modal_tambah` | Sesuai (di browser, input number dibatasi 1–99) | Lulus |
| BB-T07 | Batas 99 per baris | 60 lalu 40 Americano tanpa catatan; tombol + di jumlah 99 | "Jumlah maksimal 99"; catatan berbeda boleh menjadi baris baru | Otomatis | `test_gabungan_jumlah_lebih_dari_99_ditolak`, `test_batas_99_berlaku_per_baris`, `test_tombol_tambah_ditolak_di_jumlah_99` | Sesuai | Lulus |
| BB-T08 | Catatan lebih dari 100 karakter | 101 karakter | "Catatan maksimal 100 karakter" | Otomatis | `test_catatan_lebih_dari_100_karakter_ditolak` | Sesuai (di browser, input dibatasi `maxlength` 100) | Lulus |
| BB-T09 | Stok tidak cukup saat tambah | Matcha Latte jumlah 29 (Matcha Bubuk 1.000 g, 35 g/porsi) | "Stok Matcha Bubuk tidak mencukupi"; keranjang tidak berubah | Otomatis + Manual | `test_stok_tidak_cukup_ditolak_dengan_nama_bahan`, `test_validasi_stok_menghitung_semua_baris_menu_yang_sama`, `test_validasi_stok_memperhitungkan_bahan_yang_dipakai_menu_lain`, `test_takaran_desimal_dihitung_tepat`, `ValidasiStokTest` (basis path 1.2 a) | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-T10 | Menu tanpa resep / Hidden dikirim ke keranjang | Request langsung ke menu tanpa resep / Hidden | "Menu [X] belum memiliki resep" / "Menu [X] tidak tersedia" | Otomatis | `test_menu_tanpa_resep_ditolak`, `test_menu_hidden_atau_tidak_ada_tidak_bisa_ditambahkan` | Sesuai (di browser, kartu Habis tidak bisa diklik, menu Hidden tidak tampil) | Lulus |
| BB-T11 | Menu di keranjang menjadi Hidden | Americano di keranjang; Admin mengubahnya ke Hidden; kasir memuat ulang POS | Baris Americano dibuang, toast kuning "Menu Americano tidak tersedia"; bayar ditolak | Otomatis + Manual | `test_menu_di_keranjang_yang_menjadi_hidden_dibuang_dengan_peringatan`, `PembayaranTest::test_menu_menjadi_hidden_sebelum_bayar_ditolak` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-T12 | Tombol + / − | Baris jumlah 2: +, −, − | Jumlah 3, 2, lalu − di jumlah 1 membuka konfirmasi; + ditolak jika stok kurang | Otomatis + Manual | `test_tombol_tambah_menambah_satu`, `test_tombol_tambah_ditolak_jika_stok_kurang`, `test_tombol_kurang_mengurangi_satu_dan_tidak_pernah_di_bawah_satu`, `test_ubah_jumlah_aksi_atau_kunci_tidak_valid_ditolak` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-T13 | Hapus item dengan konfirmasi | Klik Hapus → Batal, lalu Hapus → Hapus | Modal "Hapus dari Keranjang" / "Hapus Aren Latte dari keranjang?"; Batal tidak menghapus; hanya baris itu yang terhapus | Otomatis + Manual | `test_tombol_baris_keranjang_dan_konfirmasi_hapus`, `test_hapus_dari_keranjang_hanya_menghapus_baris_itu`, `test_hapus_baris_yang_tidak_ada_404` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-T14 | Kode HTML pada catatan | Catatan `<b>tebal</b>` | Tampil sebagai teks di keranjang, modal, dan struk | Otomatis + Manual | `test_nama_menu_dan_catatan_di_keranjang_ter_escape`, `test_pesan_konfirmasi_dengan_nama_menu_berisi_html_tampil_sebagai_teks`, `PembayaranTest::test_catatan_html_di_struk_ter_escape` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-T15 | Tekan Bayar | Keranjang berisi 2 Americano | Modal "Pembayaran" berisi ringkasan item, total, pilihan Tunai / QRIS | Otomatis + Manual | `test_modal_pembayaran_berisi_tunai_qris_dan_form_dalam_x_data` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-T16 | Bayar dengan keranjang kosong | Request langsung ke `/transaksi/tunai` dan `/transaksi/qris` | "Keranjang masih kosong"; tidak ada transaksi | Otomatis | `test_keranjang_kosong_ditolak` | Sesuai (di browser, tombol Bayar nonaktif) | Lulus |
| BB-T17 | Tunai: uang kurang | Total Rp 19.000, Uang Diterima 15.000 | Pratinjau dan pesan "Uang kurang Rp 4.000"; modal Tunai terbuka lagi; tidak ada transaksi | Otomatis + Manual | `test_uang_kurang_ditolak_dengan_selisih`, `test_error_nominal_membuka_lagi_modal_tunai` | Otomatis: sesuai. Manual: belum diuji manual (pernah dicek saat S2-02) | Lulus (otomatis); manual menyusul |
| BB-T18 | Tunai: nominal tidak valid | kosong, huruf, desimal, negatif, 4294967296 | "Nominal uang harus berupa angka" | Otomatis | `test_nominal_tidak_valid_ditolak` (5 kasus) | Sesuai | Lulus |
| BB-T19 | Tunai: uang pas | Total Rp 19.000, Uang Diterima 19.000 | Pratinjau "Uang Pas, tidak ada kembalian"; struk kembalian Rp 0 | Otomatis + Manual | `test_bayar_tunai_uang_pas` | Otomatis: sesuai. Manual: belum diuji manual (pernah dicek saat S2-02) | Lulus (otomatis); manual menyusul |
| BB-T20 | Tunai: uang lebih | Total Rp 19.000, Uang Diterima 50.000 → Proses Pembayaran | Pratinjau kembalian Rp 31.000; toast "Transaksi berhasil disimpan"; struk tampil | Otomatis + Manual | `test_bayar_tunai_menyimpan_transaksi_detail_dan_mengurangi_stok`, `test_struk_tunai_terakhir_menampilkan_semua_data` | Otomatis: sesuai. Manual: belum diuji manual (pernah dicek saat S2-02) | Lulus (otomatis); manual menyusul |
| BB-T21 | Uang kembalian tidak tersedia | Uang Diterima 50.000 → "Uang kembalian tidak tersedia" → "Beralih ke QRIS" | Peringatan "Uang kembalian tidak tersedia" + tombol "Beralih ke QRIS"; beralih ke tampilan QRIS; tidak ada yang disimpan | Otomatis + Manual | `test_modal_pembayaran_berisi_tunai_qris_dan_form_dalam_x_data` (teks dan form QRIS) | Otomatis: teks dan form sesuai. Manual (interaksi Alpine): belum diuji manual (pernah dicek saat S2-02) | Lulus (otomatis); manual menyusul |
| BB-T22 | QRIS dan konfirmasi | Pilih QRIS → Konfirmasi Pembayaran Diterima | "Silakan scan QRIS di meja" + tombol konfirmasi; setelah konfirmasi struk metode QRIS tanpa uang diterima/kembalian | Otomatis + Manual | `test_proses_qris_menandai_menunggu_konfirmasi`, `test_konfirmasi_qris_menyimpan_transaksi`, `test_struk_qris_tanpa_uang_diterima_dan_kembalian` | Otomatis: sesuai. Manual: belum diuji manual (pernah dicek saat S2-02) | Lulus (otomatis); manual menyusul |
| BB-T23 | Konfirmasi QRIS tanpa memilih QRIS / setelah keranjang berubah | Request langsung ke `/transaksi/qris/konfirmasi`; pilih QRIS lalu ubah keranjang | "Metode pembayaran wajib dipilih"; tidak ada transaksi | Otomatis | `test_konfirmasi_qris_tanpa_memilih_qris_ditolak`, `test_tanda_qris_hilang_saat_keranjang_berubah`, `test_tanda_qris_hilang_saat_jumlah_diubah_atau_baris_dihapus` | Sesuai | Lulus |
| BB-T24 | Batal pembayaran | Batal saat memilih metode, di form Tunai, dan di tampilan QRIS | Kembali ke POS, keranjang tetap, tidak ada transaksi | Otomatis + Manual | `test_batal_kembali_ke_pos_dan_keranjang_tetap` | Otomatis: sesuai. Manual: belum diuji manual (pernah dicek saat S2-02) | Lulus (otomatis); manual menyusul |
| BB-T25 | Stok habis saat bayar | Keranjang berisi Aren Latte; stok Biji Kopi diubah menjadi 1 di phpMyAdmin; bayar | "Stok Biji Kopi tidak mencukupi"; tidak ada baris transaksi baru; stok bahan lain tetap; keranjang tetap | Otomatis + Manual | `test_stok_habis_sebelum_bayar_membatalkan_semua`, `test_stok_dihitung_dari_semua_baris_menu_yang_sama`, `test_kurangi_stok_tidak_membuat_stok_minus_karena_divalidasi_ulang`, `test_simpan_transaksi_tanpa_metode_valid_ditolak` | Otomatis: sesuai. Manual: belum diuji manual (pernah dicek saat S2-02) | Lulus (otomatis); manual menyusul |
| BB-T26 | Stok berkurang otomatis | Bayar 1 Aren Latte (stok seeder) | Biji Kopi 10000 → 9982, Susu UHT 20000 → 19966, Creamer 6000 → 5991,92, SKM 5450 → 5438,95, Sirup Gula Aren 3000 → 2983, Cup 1000 → 999 | Otomatis + Manual | `test_bayar_tunai_menyimpan_transaksi_detail_dan_mengurangi_stok`, `test_stok_tepat_habis_boleh_disimpan_dan_menjadi_nol`, `ValidasiStokTest::test_kurangi_stok_sesuai_detail_transaksi`, `TransaksiModelTest::test_kurangi_stok_tepat_dua_desimal` | Otomatis: sesuai. Manual: belum diuji manual (pernah dicek saat S2-02) | Lulus (otomatis); manual menyusul |
| BB-T27 | Data transaksi di database | phpMyAdmin: `transaksi` dan `detail_transaksi` setelah BB-T20 | `transaksi`: id_user kasir, tanggal, total, metode; `detail_transaksi`: satu baris per baris keranjang, harga saat transaksi, subtotal, catatan | Otomatis + Manual | `test_bayar_tunai_menyimpan_transaksi_detail_dan_mengurangi_stok`, `test_harga_detail_diambil_dari_database_saat_disimpan`, `TransaksiModelTest::test_detail_transaksi_simpan_mengisi_subtotal`, `test_transaksi_cari_by_id_dan_get_detail` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-T28 | Kirim pembayaran dua kali | Setelah bayar, tombol Back lalu kirim ulang form Tunai | "Keranjang masih kosong"; stok tidak berkurang dua kali | Otomatis + Manual | `test_keranjang_kosong_ditolak` | Otomatis: sesuai. Manual: belum diuji manual (pernah dicek saat S2-02) | Lulus (otomatis); manual menyusul |
| BB-T29 | Struk lama | Buka `/transaksi/{id lama}/struk` sebagai Kasir dan Admin; id 999 | Struk tampil tanpa Uang Diterima dan Kembalian; id tidak ada → 404 | Otomatis + Manual | `test_struk_lama_bisa_dibuka_kasir_dan_admin_tanpa_uang_diterima`, `test_struk_yang_tidak_ada_menghasilkan_404` | Otomatis: sesuai. Manual: belum diuji manual (pernah dicek saat S2-02) | Lulus (otomatis); manual menyusul |
| BB-T30 | Tidak ada peringatan menipis setelah transaksi | Bayar menu yang membuat stok bahan ≤ minimum | Hanya toast "Transaksi berhasil disimpan" | Otomatis | `test_struk_tidak_menampilkan_peringatan_stok_menipis` | Sesuai | Lulus |
| BB-T31 | Hak akses | Tanpa login buka `/transaksi`, kirim form bayar, buka struk | Diarahkan ke halaman login | Otomatis + Manual | `TransaksiTest::test_tamu_diarahkan_ke_login`, `PembayaranTest::test_tamu_diarahkan_ke_login` | Otomatis: sesuai. Manual: belum diuji manual | Lulus (otomatis); manual menyusul |
| BB-T32 | Form bayar tanpa token CSRF | Hapus `_token` form Tunai lewat DevTools, Proses Pembayaran | Halaman 419 "Page Expired"; tidak ada transaksi | Manual | — (pengecekan CSRF dimatikan Laravel saat test) | Belum diuji manual | Belum diuji manual |
| BB-T33 | Dua kasir menyimpan bersamaan (opsional) | Dua browser (kasir1 dan admin), stok bahan hanya cukup untuk satu transaksi, Proses Pembayaran hampir bersamaan | Satu berhasil, yang lain "Stok [Nama Bahan] tidak mencukupi"; stok tidak minus | Manual | — (database uji SQLite tidak mendukung `lockForUpdate`) | Belum diuji manual | Belum diuji manual |

#### 2.7 Non-fungsional Sprint 2 (SRS 5.1.2)

| Kode | Skenario | Cara mengukur | Hasil yang diharapkan | Cara uji | Test otomatis | Hasil aktual | Status |
|---|---|---|---|---|---|---|---|
| BB-N04 | Waktu simpan transaksi sampai struk tampil (SRS 5.1.2 c) | DevTools → Network: dari klik "Proses Pembayaran" / "Konfirmasi Pembayaran Diterima" sampai halaman struk selesai dimuat | ≤ 1,5 detik | Manual | — | Belum diuji manual | Belum diuji manual |
| BB-N05 | Tampilan POS di tablet | DevTools → Toggle device, lebar 768–1279 px | Grid menu 2–3 kolom; keranjang dan modal Pembayaran tetap terbaca dan bisa dipakai | Manual | — | Belum diuji manual | Belum diuji manual |

#### 2.8 Ringkasan black box Sprint 2

| Fitur | Jumlah skenario | Otomatis saja | Otomatis + Manual | Manual saja | Lulus otomatis | Menunggu uji manual |
|---|---|---|---|---|---|---|
| SCP-004 Bahan Baku & Resep | 28 | 6 | 21 | 1 | 27 | 22 |
| SCP-002 Transaksi Penjualan | 33 | 8 | 23 | 2 | 31 | 25 |
| Non-fungsional | 2 | 0 | 0 | 2 | 0 | 2 |
| **Jumlah** | **63** | **14** | **44** | **5** | **58** | **49** |

---

### 3. Panduan uji manual Sprint 2 (untuk Ridho)

#### 3.1 Persiapan
1. Laragon menyala; `php artisan serve`; hasil `npm run build` sudah ada.
2. Catat stok awal (phpMyAdmin → `bahan_baku`) sebelum menguji transaksi. Jika stok sudah
   berubah karena uji S2-02, BB-T26 dicek dari selisihnya: Biji Kopi 18, Susu UHT 34,
   Creamer 8,08, SKM 11,05, Sirup Gula Aren 17, Cup 1.
3. Buka DevTools (F12) untuk BB-T32, BB-N04, dan BB-N05.

#### 3.2 Urutan uji
1. **Login Admin, Bahan Baku:** BB-B01, BB-B02, BB-B03 (buat "Gula Uji"), BB-B04 (buat "Es Uji"),
   BB-B05 sampai BB-B11, BB-B12 dan BB-B13 pada "Gula Uji", BB-B15, BB-B27 (setelah itu hapus
   bahan tersebut), BB-B28 (hapus bahan duplikat jika ada).
2. **Mapping Resep:** buat menu "Kopi Uji" di Kelola Data Menu, lalu BB-B17, BB-B18, BB-B20,
   BB-B21, BB-B22. Biarkan resep Kopi Uji dulu.
3. **Admin di POS:** BB-T02 (1 Americano, Tunai uang pas).
4. **Login Kasir:** BB-B25 (403), lalu BB-T01, BB-T04, BB-T05, BB-T09, BB-T12, BB-T13, BB-T14.
5. **Pembayaran:** BB-T15, BB-T17, BB-T19, BB-T21, BB-T24, lalu BB-T20 sambil mengukur BB-N04,
   BB-T26, BB-T27, BB-T28, BB-T22, BB-T29.
6. **Kondisi khusus:**
   1. BB-T11: Admin di browser lain mengubah Americano ke Hidden, lalu kembalikan ke Aktif.
   2. BB-T25: ubah stok Biji Kopi ke 1 di phpMyAdmin, lalu kembalikan nilainya.
   3. BB-T32, BB-T33 (opsional).
7. **Login Admin lagi:** BB-B23 (hapus resep Kopi Uji), lalu BB-T03 sebagai kasir (Kopi Uji
   tanpa resep tampil "Habis"), lalu BB-B14 pada "Gula Uji" dan "Es Uji".
8. **Non-fungsional:** BB-N05. **phpMyAdmin:** BB-B26.

#### 3.3 SQL bantu (phpMyAdmin, database `db_pos_rpl`)

Melihat stok bahan untuk BB-T26:
```sql
SELECT nama_bahan, stok FROM bahan_baku ORDER BY id_bahan_baku;
```

Melihat transaksi terakhir dan detailnya untuk BB-T27:
```sql
SELECT t.id_transaksi, u.nama, t.tanggal, t.total, t.metode_pembayaran,
       m.nama_menu, d.jumlah, d.harga, d.subtotal, d.catatan
FROM transaksi t
JOIN users u ON u.id_user = t.id_user
JOIN detail_transaksi d ON d.id_transaksi = t.id_transaksi
JOIN menu m ON m.id_menu = d.id_menu
ORDER BY t.id_transaksi DESC, d.id_detail
LIMIT 10;
```

Transaksi hasil uji tidak dihapus, karena akan menjadi data riwayat untuk uji laporan di Sprint 3.
Jangan menjalankan ulang `BahanBakuSeeder` (mengembalikan stok ke nilai awal) dan jangan memakai
`migrate:fresh`.

#### 3.4 Screenshot yang diambil
- Hasil `php artisan test --testdox` (bagian BahanBaku, Resep, Transaksi, ValidasiStok, Pembayaran)
- BB-B02 (badge Menipis), BB-B04 (toast peringatan), BB-B05/BB-B20 (pesan validasi),
  BB-B15 (toast tolak hapus), BB-B17 (Mapping Resep), BB-B22 (form ubah resep)
- BB-T03 (label Habis), BB-T05 (dua baris catatan), BB-T09 (toast stok), BB-T13 (modal hapus),
  BB-T17, BB-T19, BB-T20, BB-T21 (modal Tunai), BB-T22 (modal QRIS), BB-T25 (toast stok saat bayar)
- Struk: BB-T20 (Tunai), BB-T22 (QRIS), BB-T29 (struk lama)
- BB-T26 dan BB-T27 (phpMyAdmin sebelum dan sesudah)
- BB-N04 (tab Network), BB-N05 (tampilan tablet)

Setelah uji manual, isi kolom **Hasil aktual** dan **Status**
(`Lulus` / `Gagal` + keterangan). Temuan gagal dicatat di catatan deviasi/temuan `PROGRESS.md`.

---

## Sprint 3 — SCP-005 Mengelola Laporan & Keuangan

Tanggal uji otomatis: 2026-12-22 · Branch: `sprint3-testing`
Lingkungan: PHP 8.3.30, Laravel 13, PHPUnit 12.5, database uji SQLite `:memory:`

### 1. White box

#### 1.1 Hasil `php artisan test`

```
Tests: 399 passed (1612 assertions)
```

| File test | Jumlah test | Yang diuji |
|---|---|---|
| `tests/Feature/AuthTest.php` | 27 | Sprint 1 (tetap lulus) |
| `tests/Feature/UserModelTest.php` | 4 | Sprint 1 (tetap lulus) |
| `tests/Feature/MenuTest.php` | 42 | Sprint 1 (tetap lulus) |
| `tests/Feature/MenuModelTest.php` | 6 | Sprint 1 (tetap lulus) |
| `tests/Feature/LayoutKomponenTest.php` | 13 | Sprint 1 (tetap lulus) |
| `tests/Feature/BahanBakuTest.php` | 43 | Sprint 2 (tetap lulus) |
| `tests/Feature/BahanBakuModelTest.php` | 9 | Sprint 2 (tetap lulus) |
| `tests/Feature/ResepTest.php` | 34 | Sprint 2 (tetap lulus) |
| `tests/Feature/ResepModelTest.php` | 3 | Sprint 2 (tetap lulus) |
| `tests/Feature/TransaksiTest.php` | 40 | Sprint 2 (tetap lulus) |
| `tests/Feature/ValidasiStokTest.php` | 10 | Sprint 2 (tetap lulus) |
| `tests/Feature/PembayaranTest.php` | 33 | Sprint 2 (tetap lulus) |
| `tests/Feature/TransaksiModelTest.php` | 9 | Sprint 2 (tetap lulus) |
| `tests/Feature/DatabaseSeederTest.php` | 9 | Sprint 2 (tetap lulus) |
| `tests/Feature/TutupKasirTest.php` | 30 | Total tunai ideal, selisih, batas 10%, keterangan, anomali, satu tutup kasir per tanggal, hak akses, basis path `simpan()`, `hitungSelisih()`, `cekSelisihBesar()` |
| `tests/Feature/TutupKasirModelTest.php` | 10 | `Transaksi::getTotalTunai()`, `simpan()`/`getByTanggal()`, `isAnomali()` |
| `tests/Feature/PengeluaranTest.php` | 30 | Form, simpan, validasi SRS 6.2 e.3, batas nominal, tanggal WIB, hak akses |
| `tests/Feature/PengeluaranModelTest.php` | 3 | Tabel, kategori, `simpan()` + relasi |
| `tests/Feature/LaporanTest.php` | 32 | Dashboard, laba rugi harian/mingguan/bulanan, tanggal acuan, ekspor PDF, hak akses, basis path `hitungLabaBersih()` |
| `tests/Feature/LaporanModelTest.php` | 11 | `getByPeriode()`, `getTotal()`, `hitungHPP()` (pembulatan, tanpa resep, harga beli saat ini), `getMenuTerlaris()` (termasuk menu Hidden) |
| `tests/Unit/ExampleTest.php` | 1 | Bawaan Laravel |
| **Jumlah** | **399** | **1612 assertions, semua lulus** |

Jumlah test sudah termasuk data provider (setiap kasus dihitung satu test).

**Pembaruan S3-06 dan S3-05 (2026-12-22, branch `sprint3-perbaikan`):** `Tests: 401 passed (1623 assertions)`.
`TutupKasirTest` menjadi 32 test (+2: `test_uang_fisik_tepat_batas_maksimal_diterima`,
`test_uang_fisik_di_atas_batas_maksimal_ditolak`) setelah batas uang fisik diturunkan ke 2.147.483.647
(Temuan T1). Setelah 9 paket diperbarui (S3-05), `composer audit`: "No security vulnerability
advisories found" dan 401 test tetap lulus.

Test baru di S3-04 (16 test) untuk menutup celah basis path dan black box:
- `TutupKasirTest::test_batas_sepuluh_persen_saat_simpan` (3 kasus: 55.000, 44.999, 55.001)
- `TutupKasirTest::test_keterangan_lebih_dari_16000_karakter_ditolak`
- `TutupKasirTest::test_hitung_selisih_menghitung_total_tunai_jika_belum_dihitung`
- `TutupKasirTest::test_cek_selisih_besar_menghitung_total_tunai_jika_belum_dihitung`
- `PengeluaranTest::test_semua_input_kosong_menampilkan_semua_pesan`
- `PengeluaranTest::test_nominal_batas_bawah_dan_atas_diterima`
- `LaporanTest::test_tanggal_acuan_kosong_dan_hari_ini_diterima`
- `LaporanTest::test_mingguan_tanggal_acuan_hari_minggu`
- `LaporanTest::test_ekspor_pdf_periode_tidak_dikenal_dianggap_harian`
- `LaporanTest::test_hitung_laba_bersih_menghitung_bagian_yang_belum_ada` (3 kasus)
- `LaporanModelTest::test_menu_hidden_yang_terjual_tetap_masuk_menu_terlaris`
- `LaporanModelTest::test_hpp_memakai_harga_beli_saat_ini`

#### 1.2 Basis path testing

Cara menghitung V(G) sama dengan Sprint 1 (1.2) dan Sprint 2 (1.2), ditambah rumus ketiga:

- **V(G) = E − N + 2** (E = edge, N = node);
- **V(G) = P + 1** (P = predicate node);
- **V(G) = R**, dengan R = jumlah region pada flow graph (daerah tertutup + 1 daerah luar).

Aturan tambahan di Sprint 3:
- Operator `??` (pakai nilai yang sudah dihitung, atau hitung dulu jika masih kosong) dan
  operator `? :` dihitung sebagai predicate node, karena keduanya punya dua cabang.
- Pada `validasiInput()`, setiap aturan Validator dihitung sebagai titik keputusan (sama seperti
  `validate()` di Sprint 1). Validator memeriksa semua field lalu mengumpulkan semua pesan.
- Method privat yang jalurnya tidak bisa dicapai lewat route diuji langsung dengan
  `ReflectionMethod` (sama seperti `simpanTransaksi()` di Sprint 2).

##### a. `TutupKasirController::simpan(request)`

Flow graph (node bernomor; edge dicantumkan di tabel):

```
 (1)  getByTanggal(hari ini) sudah ada?                       ya → (2)   tidak → (3)
 (2)  toast kuning "Tutup kasir hari ini sudah dilakukan"             → (15)
 (3)  validate uang_fisik lolos?                               tidak → (4) ya → (5)
 (4)  kembali + pesan uang fisik                                     → (15)
 (5)  totalKas = hitungTotalTunaiIdeal(); selisih = hitungSelisih(uangFisik);
      selisihBesar = cekSelisihBesar(selisih)                        → (6)
 (6)  selisihBesar? (aturan keterangan, operator ? :)          ya → (7)   tidak → (8)
 (7)  aturan keterangan 'required'                                   → (9)
 (8)  aturan keterangan 'nullable'                                   → (9)
 (9)  validate keterangan lolos?                               tidak → (10) ya → (11)
 (10) kembali + pesan keterangan                                     → (15)
 (11) new TutupKasir(id_user, tanggal, total_kas, uang_fisik, selisih, keterangan) → (12)
 (12) selisihBesar?                                            ya → (13)  tidak → (14)
 (13) catatAnomali() → Log::warning                                  → (14)
 (14) TutupKasir::simpan(); "Tutup kasir berhasil disimpan"          → (15)
 (15) selesai
```

| Besaran | Nilai |
|---|---|
| Node (N) | 15 |
| Edge (E) | 19: 1-2, 1-3, 2-15, 3-4, 3-5, 4-15, 5-6, 6-7, 6-8, 7-9, 8-9, 9-10, 9-11, 10-15, 11-12, 12-13, 12-14, 13-14, 14-15 |
| Predicate node (P) | 5: node 1, 3, 6, 9, 12 |
| Region (R) | 6 (5 daerah tertutup + 1 daerah luar) |
| **V(G)** | **E − N + 2 = 19 − 15 + 2 = 6** · **P + 1 = 5 + 1 = 6** · **R = 6** |

Data uji: transaksi Tunai hari ini 15.000 + 35.000 = 50.000 (QRIS dan hari lain tidak dihitung).

| Jalur | Urutan node | Kondisi | Hasil yang diharapkan | Test yang membuktikan | Status |
|---|---|---|---|---|---|
| 1 | 1-2-15 | Tutup kasir hari ini sudah ada | "Tutup kasir hari ini sudah dilakukan"; tetap 1 data | `test_tutup_kasir_kedua_di_hari_yang_sama_ditolak` | Lulus |
| 2 | 1-3-4-15 | Uang fisik kosong/huruf/negatif/desimal/melebihi batas | "Uang fisik wajib diisi" / "Uang fisik harus berupa angka"; tidak tersimpan | `test_validasi_uang_fisik` (6 kasus) | Lulus |
| 3 | 1-3-5-6-8-9-11-12-14-15 | Selisih ≤ 10% (uang 50.000 / 45.000) | Tersimpan, tidak ada log anomali | `test_uang_pas_tersimpan_dengan_selisih_nol`, `test_tepat_sepuluh_persen_tidak_wajib_keterangan` | Lulus |
| 4 | 1-3-5-6-7-9-10-15 | Selisih > 10% (uang 40.000), keterangan kosong/spasi | "Keterangan wajib diisi karena selisih lebih dari 10%"; tidak tersimpan, tidak ada log | `test_selisih_besar_tanpa_keterangan_ditolak_dan_tidak_dicatat` | Lulus |
| 5 | 1-3-5-6-7-9-11-12-13-14-15 | Selisih > 10% (uang 60.000) + keterangan | Tersimpan, `Log::warning` "Anomali tutup kasir: selisih lebih dari 10%" satu kali | `test_selisih_besar_dengan_keterangan_tersimpan_dan_dicatat_anomali` | Lulus |
| 6 | 1-3-5-6-8-9-10-15 | Selisih ≤ 10%, keterangan 16.001 karakter | "Keterangan maksimal 16.000 karakter"; tidak tersimpan (16.000 karakter diterima) | `test_keterangan_lebih_dari_16000_karakter_ditolak` (baru) | Lulus |

Kombinasi 6-8 … 12-13 dan 6-7 … 12-14 **tidak mungkin terjadi**, karena node 6 dan node 12 memeriksa
nilai `selisihBesar` yang sama.

##### b. `TutupKasirController::hitungSelisih(uangFisik)`

```
 (1) $totalKas sudah dihitung? (operator ??)    ya → (2)   tidak → (3)
 (2) pakai $totalKas                                    → (4)
 (3) hitungTotalTunaiIdeal() (Transaksi::getTotalTunai(hari ini)) → (4)
 (4) return uangFisik − totalKas
```

| Besaran | Nilai |
|---|---|
| Node (N) | 4 |
| Edge (E) | 4: 1-2, 1-3, 2-4, 3-4 |
| Predicate node (P) | 1: node 1 |
| Region (R) | 2 |
| **V(G)** | **4 − 4 + 2 = 2** · **1 + 1 = 2** · **R = 2** |

| Jalur | Urutan node | Kondisi | Hasil yang diharapkan | Test yang membuktikan | Status |
|---|---|---|---|---|---|
| 1 | 1-2-4 | Dipanggil dari `simpan()` setelah total kas dihitung | Selisih = uang fisik − 50.000 (0, −4.000, +2.000) | `test_uang_pas_tersimpan_dengan_selisih_nol`, `test_selisih_kecil_tanpa_keterangan_boleh_disimpan`, `test_selisih_kecil_dengan_keterangan_tersimpan` | Lulus |
| 2 | 1-3-4 | Dipanggil langsung, total kas belum dihitung | Total tunai dihitung dulu: 46.000 → −4.000, 52.000 → +2.000, 50.000 → 0 | `test_hitung_selisih_menghitung_total_tunai_jika_belum_dihitung` (baru) | Lulus |

##### c. `TutupKasirController::cekSelisihBesar(selisih)` (privat)

Perbandingan `|selisih| × 10 > totalKas` ditulis sebagai satu ekspresi `return`, tetapi dihitung
sebagai predicate node karena itu aturan 10% dari SRS 6.2 e.2.

```
 (1) $totalKas sudah dihitung? (operator ??)    ya → (2)   tidak → (3)
 (2) pakai $totalKas                                    → (4)
 (3) hitungTotalTunaiIdeal()                            → (4)
 (4) |selisih| × 10 > totalKas?                 ya → (5)   tidak → (6)
 (5) true (selisih besar / anomali)                     → (7)
 (6) false                                              → (7)
 (7) selesai
```

| Besaran | Nilai |
|---|---|
| Node (N) | 7 |
| Edge (E) | 8: 1-2, 1-3, 2-4, 3-4, 4-5, 4-6, 5-7, 6-7 |
| Predicate node (P) | 2: node 1, 4 |
| Region (R) | 3 |
| **V(G)** | **8 − 7 + 2 = 3** · **2 + 1 = 3** · **R = 3** |

| Jalur | Urutan node | Kondisi | Hasil yang diharapkan | Test yang membuktikan | Status |
|---|---|---|---|---|---|
| 1 | 1-2-4-5-7 | Dari `simpan()`, selisih > 10% (60.000; 44.999; 55.001) | true → keterangan wajib | `test_selisih_besar_dengan_keterangan_tersimpan_dan_dicatat_anomali`, `test_batas_sepuluh_persen_saat_simpan` (44.999, 55.001) | Lulus |
| 2 | 1-2-4-6-7 | Dari `simpan()`, selisih tepat 10% (45.000; 55.000) | false → keterangan tidak wajib | `test_tepat_sepuluh_persen_tidak_wajib_keterangan`, `test_batas_sepuluh_persen_saat_simpan` (55.000) | Lulus |
| 3 | 1-3-4-5-7 / 1-3-4-6-7 | Dipanggil langsung (ReflectionMethod), total kas belum dihitung | 5.000 → false; 5.001 dan −5.001 → true | `test_cek_selisih_besar_menghitung_total_tunai_jika_belum_dihitung` (baru) | Lulus |

Test pendukung: `test_total_kas_nol_dan_uang_nol_tidak_anomali` dan
`test_total_kas_nol_dan_ada_uang_wajib_keterangan` (total kas 0, tanpa pembagian nol), serta
`TutupKasirModelTest::test_is_anomali` (rumus yang sama di model).

##### d. `PengeluaranController::store(request)` + `validasiInput(request)`

Node 1–10 adalah aturan Validator di `validasiInput()`; node 11 adalah `if` di `store()`.

```
 (1)  kategori ada di KATEGORI?                           tidak → (2)  ya → (3)
 (2)  catat "Kategori wajib dipilih"                             → (3)
 (3)  jumlah bilangan bulat 1–4.294.967.295?              tidak → (4)  ya → (5)
 (4)  catat "Nominal harus berupa angka positif"                 → (5)
 (5)  tanggal diisi, format Y-m-d, tanggal ada?           tidak → (6)  ya → (7)
 (6)  catat "Tanggal wajib diisi" (bail: node 7 dilewati)        → (9)
 (7)  tanggal ≤ hari ini (WIB)?                           tidak → (8)  ya → (9)
 (8)  catat "Tanggal tidak boleh melebihi hari ini"              → (9)
 (9)  keterangan kosong atau ≤ 255 karakter?              tidak → (10) ya → (11)
 (10) catat "Keterangan maksimal 255 karakter"                   → (11)
 (11) [store] validasiInput() true (tidak ada pesan)?     tidak → (12) ya → (13)
 (12) back()->withErrors()->withInput()                          → (14)
 (13) id_user = pengguna login; simpan(); "Pengeluaran berhasil dicatat" → (14)
 (14) selesai
```

| Besaran | Nilai |
|---|---|
| Node (N) | 14 |
| Edge (E) | 19: 1-2, 1-3, 2-3, 3-4, 3-5, 4-5, 5-6, 5-7, 6-9, 7-8, 7-9, 8-9, 9-10, 9-11, 10-11, 11-12, 11-13, 12-14, 13-14 |
| Predicate node (P) | 6: node 1, 3, 5, 7, 9, 11 |
| Region (R) | 7 |
| **V(G)** | **19 − 14 + 2 = 7** · **6 + 1 = 7** · **R = 7** |

| Jalur | Urutan node | Kondisi | Hasil yang diharapkan | Test yang membuktikan | Status |
|---|---|---|---|---|---|
| 1 | 1-3-5-7-9-11-13-14 | Semua input valid | Tersimpan dengan id_user pengguna login; "Pengeluaran berhasil dicatat" | `test_pengeluaran_valid_tersimpan`, `test_semua_kategori_bisa_disimpan` | Lulus |
| 2 | 1-2-3-5-7-9-11-12-14 | Kategori kosong / di luar pilihan | "Kategori wajib dipilih"; tidak tersimpan | `test_validasi_input` (kategori kosong, kategori di luar pilihan) | Lulus |
| 3 | 1-3-4-5-7-9-11-12-14 | Nominal kosong/0/negatif/desimal/huruf/melebihi batas | "Nominal harus berupa angka positif" | `test_validasi_input` (6 kasus nominal) | Lulus |
| 4 | 1-3-5-6-9-11-12-14 | Tanggal kosong / format salah / 31-02 | "Tanggal wajib diisi" | `test_validasi_input` (3 kasus tanggal) | Lulus |
| 5 | 1-3-5-7-8-9-11-12-14 | Tanggal besok | "Tanggal tidak boleh melebihi hari ini" | `test_validasi_input` (tanggal besok), `test_hari_ini_mengikuti_wib` | Lulus |
| 6 | 1-3-5-7-9-10-11-12-14 | Keterangan 256 karakter | "Keterangan maksimal 255 karakter" | `test_validasi_input` (keterangan 256 karakter) | Lulus |

Keenam jalur sudah melewati semua 19 edge. **Jalur independen ke-7 tidak mungkin terjadi**: tidak
ada input yang mendapat pesan di node 1–10 tetapi lolos di node 11 (`validasiInput()` mengembalikan
false jika ada satu pesan saja).
Test pendukung: `test_semua_input_kosong_menampilkan_semua_pesan` (baru, jalur
1-2-3-4-5-6-9-11-12-14: tiga pesan muncul sekaligus) dan `test_nominal_batas_bawah_dan_atas_diterima`
(baru, nominal 1 dan 4.294.967.295 diterima).

##### e. `LaporanController::labaRugi(periode)`

Helper `jenisPeriode()`, `tanggalAcuan()`, dan `buatPeriode()` digabung ke flow graph ini. Pemeriksaan
`instanceof RedirectResponse` di `labaRugi()` disatukan dengan node 4, karena hasilnya selalu sama
dengan hasil validasi tanggal.

```
 (1)  periode ada di PERIODE (harian/mingguan/bulanan)?    ya → (2)   tidak → (3)
 (2)  jenis = periode                                             → (4)
 (3)  jenis = 'harian'                                            → (4)
 (4)  ?tanggal gagal validasi (format salah / > hari ini)? ya → (5)   tidak → (6)
 (5)  redirect ke laporan hari ini + pesan                        → (15)
 (6)  ?tanggal diisi?                                       ya → (7)   tidak → (8)
 (7)  tanggal acuan = ?tanggal                                    → (9)
 (8)  tanggal acuan = hari ini                                    → (9)
 (9)  jenis mingguan?                                       ya → (10)  tidak → (11)
 (10) periode = Senin–Minggu yang memuat tanggal acuan            → (14)
 (11) jenis bulanan?                                        ya → (12)  tidak → (13)
 (12) periode = tanggal 1 s.d. akhir bulan                        → (14)
 (13) periode = tanggal acuan saja (harian)                       → (14)
 (14) dataLaporan(): hitungOmzet → hitungHPP → hitungBiayaOperasional →
      hitungLabaBersih → getByPeriode, getMenuTerjualTanpaResep → view → (15)
 (15) selesai
```

| Besaran | Nilai |
|---|---|
| Node (N) | 15 |
| Edge (E) | 19: 1-2, 1-3, 2-4, 3-4, 4-5, 4-6, 5-15, 6-7, 6-8, 7-9, 8-9, 9-10, 9-11, 10-14, 11-12, 11-13, 12-14, 13-14, 14-15 |
| Predicate node (P) | 5: node 1, 4, 6, 9, 11 |
| Region (R) | 6 |
| **V(G)** | **19 − 15 + 2 = 6** · **5 + 1 = 6** · **R = 6** |

| Jalur | Urutan node | Kondisi | Hasil yang diharapkan | Test yang membuktikan | Status |
|---|---|---|---|---|---|
| 1 | 1-2-4-6-8-9-11-13-14-15 | Harian tanpa tanggal; 1 Aren Latte + pengeluaran 5.000 | Omzet 19.000, HPP 6.399, Biaya 5.000, Laba 7.601 | `test_laba_rugi_satu_aren_latte_dan_pengeluaran_5000` | Lulus |
| 2 | 1-3-4-6-8-9-11-13-14-15 | Periode "tahunan" | Dianggap harian | `test_periode_tidak_dikenal_dianggap_harian` | Lulus |
| 3 | 1-2-4-5-15 | Tanggal 23/12 (besok) / format salah / 31-02 | Redirect + "Tanggal tidak boleh melebihi hari ini" / "Tanggal wajib diisi" | `test_tanggal_melebihi_hari_ini_ditolak`, `test_tanggal_format_salah_ditolak` | Lulus |
| 4 | 1-2-4-6-7-9-11-13-14-15 | Harian, tanggal acuan 20/12 | Omzet hari itu saja | `test_harian_dengan_tanggal_acuan` | Lulus |
| 5 | 1-2-4-6-8-9-10-14-15 | Mingguan tanpa tanggal | Periode 21/12–27/12 (Senin–Minggu) | `test_mingguan_senin_sampai_minggu` | Lulus |
| 6 | 1-2-4-6-7-9-11-12-14-15 | Bulanan, tanggal acuan 10/11 | Periode 01/11–30/11 | `test_bulanan_dengan_tanggal_acuan_bulan_lalu` | Lulus |

Test pendukung: `test_tanggal_acuan_kosong_dan_hari_ini_diterima` (baru, batas tepat hari ini) dan
`test_mingguan_tanggal_acuan_hari_minggu` (baru, acuan hari Minggu → 14/12–20/12).

##### f. Function hitung laporan

**`hitungOmzet(periode)`, `hitungHPP(periode)`, `hitungBiayaOperasional(periode)` (controller, privat)**:
tidak ada percabangan (N = 2, E = 1, P = 0, R = 1), sehingga **V(G) = 1 − 2 + 2 = 1 · 0 + 1 = 1 · R = 1**.
Satu jalur masing-masing dibuktikan oleh jalur 1 pada 1.2 e (`test_laba_rugi_satu_aren_latte_dan_pengeluaran_5000`). Status: Lulus.

**`DetailTransaksi::hitungHPP(periode)` (model)**:

```
 (1) jumlah terjual per menu; ambil resep menu-menu itu      → (2)
 (2) loop resep: masih ada baris?             ya → (3)   tidak → (4)
 (3) total += jumlah terjual × takaran (seperseratus) × harga_beli → (2)
 (4) bulatkan sekali ke rupiah (,50 ke atas); return
```

| Besaran | Nilai |
|---|---|
| Node (N) | 4 |
| Edge (E) | 4: 1-2, 2-3, 3-2, 2-4 |
| Predicate node (P) | 1: node 2 |
| Region (R) | 2 |
| **V(G)** | **4 − 4 + 2 = 2** · **1 + 1 = 2** · **R = 2** |

| Jalur | Urutan node | Kondisi | Hasil yang diharapkan | Test yang membuktikan | Status |
|---|---|---|---|---|---|
| 1 | 1-2-4 | Tidak ada penjualan | HPP 0 | `LaporanModelTest::test_hpp_nol_jika_tidak_ada_penjualan` | Lulus |
| 2 | 1-2-3-2-…-4 | 1 Aren Latte (6 baris resep) | 6.399,45 → 6.399 | `LaporanModelTest::test_hpp_satu_aren_latte_dari_resep_asli_adalah_6399` | Lulus |

Test pendukung: `test_hpp_dijumlah_tepat_dulu_lalu_dibulatkan_sekali`,
`test_hpp_setengah_rupiah_dibulatkan_ke_atas`, `test_hpp_menu_tanpa_resep_dihitung_nol_dan_namanya_dilaporkan`,
`test_hpp_memakai_harga_beli_saat_ini` (baru, deviasi No 90).

**`LaporanController::hitungLabaBersih(periode)` (privat)**:

```
 (1)  $omzet sudah dihitung? (??)              ya → (2)   tidak → (3)
 (2)  pakai $omzet                                   → (4)
 (3)  hitungOmzet(periode)                           → (4)
 (4)  $hpp sudah dihitung? (??)                ya → (5)   tidak → (6)
 (5)  pakai $hpp                                     → (7)
 (6)  hitungHPP(periode)                             → (7)
 (7)  $biayaOperasional sudah dihitung? (??)   ya → (8)   tidak → (9)
 (8)  pakai $biayaOperasional                        → (10)
 (9)  hitungBiayaOperasional(periode)                → (10)
 (10) return omzet − hpp − biaya operasional
```

| Besaran | Nilai |
|---|---|
| Node (N) | 10 |
| Edge (E) | 12: 1-2, 1-3, 2-4, 3-4, 4-5, 4-6, 5-7, 6-7, 7-8, 7-9, 8-10, 9-10 |
| Predicate node (P) | 3: node 1, 4, 7 |
| Region (R) | 4 |
| **V(G)** | **12 − 10 + 2 = 4** · **3 + 1 = 4** · **R = 4** |

Data uji: 1 Aren Latte + pengeluaran 5.000 pada 22/12 → 19.000 − 6.399 − 5.000 = 7.601.

| Jalur | Urutan node | Kondisi | Hasil yang diharapkan | Test yang membuktikan | Status |
|---|---|---|---|---|---|
| 1 | 1-2-4-5-7-8-10 | Dari `dataLaporan()`, ketiga nilai sudah dihitung | 7.601; laba minus −7.399 | `test_laba_rugi_satu_aren_latte_dan_pengeluaran_5000`, `test_laba_rugi_minus_ditampilkan_dengan_tanda_minus` | Lulus |
| 2 | 1-3-4-5-7-8-10 | Omzet belum dihitung (ReflectionMethod) | 7.601 | `test_hitung_laba_bersih_menghitung_bagian_yang_belum_ada` (baru, kasus "omzet belum dihitung") | Lulus |
| 3 | 1-2-4-6-7-8-10 | HPP belum dihitung | 7.601 | `test_hitung_laba_bersih_menghitung_bagian_yang_belum_ada` (baru, kasus "hpp belum dihitung") | Lulus |
| 4 | 1-2-4-5-7-9-10 | Biaya operasional belum dihitung | 7.601 | `test_hitung_laba_bersih_menghitung_bagian_yang_belum_ada` (baru, kasus "biaya operasional belum dihitung") | Lulus |

##### g. Ringkasan basis path Sprint 3

| Function | V(G) | Jalur yang mungkin | Sudah ada test sebelum S3-04 | Ditutup test baru S3-04 | Status |
|---|---|---|---|---|---|
| `TutupKasirController::simpan()` | 6 | 6 | 5 | 1 (jalur 6) | 6/6 lulus |
| `TutupKasirController::hitungSelisih()` | 2 | 2 | 1 | 1 (jalur 2) | 2/2 lulus |
| `TutupKasirController::cekSelisihBesar()` | 3 | 3 | 2 | 1 (jalur 3) | 3/3 lulus |
| `PengeluaranController::store()` + `validasiInput()` | 7 | 6 (1 tidak mungkin) | 6 | 0 | 6/6 lulus |
| `LaporanController::labaRugi()` | 6 | 6 | 6 | 0 | 6/6 lulus |
| `hitungOmzet()`, `hitungHPP()`, `hitungBiayaOperasional()` | 1 + 1 + 1 | 3 | 3 | 0 | 3/3 lulus |
| `DetailTransaksi::hitungHPP()` | 2 | 2 | 2 | 0 | 2/2 lulus |
| `LaporanController::hitungLabaBersih()` | 4 | 4 | 1 | 3 (jalur 2–4) | 4/4 lulus |
| **Jumlah** | | **32** | **26** | **6** | **32/32 lulus** |

---

### 2. Black box

Keterangan kolom:
- **Cara uji**: Otomatis (feature test), Manual (browser), atau Otomatis + Manual.
- **Hasil otomatis**: diisi dari hasil `php artisan test` tanggal 2026-12-22. "—" jika tidak ada test otomatis.
- **Hasil uji manual**: dikosongkan, diisi Ridho setelah uji di browser. "—" jika skenario hanya otomatis.
- **Status**: `Lulus` hanya untuk skenario Otomatis yang test-nya lulus. Skenario Otomatis + Manual
  dan Manual berstatus `Menunggu uji manual` sampai diuji Ridho.

Semua skenario dijalankan sebagai Admin (`admin` / `Admin#123`) kecuali disebutkan lain.

#### 2.9 Tutup Kasir (SRS 4.1 SCP-005 a–b, 4.3.5, 4.6.5, 5.1.3 f, 6.1 e.1–2, 6.2 e.1–2)

T = Total Tunai Seharusnya di halaman Tutup Kasir. Contoh angka memakai T = 19.000 (lihat 3.2).

| Kode | Skenario | Data uji | Hasil yang diharapkan | Cara uji | Test otomatis | Hasil otomatis | Hasil uji manual | Status |
|---|---|---|---|---|---|---|---|---|
| BB-K01 | Membuka Tutup Kasir | Sidebar → Tutup Kasir | "Total Tunai Seharusnya" = jumlah transaksi Tunai hari ini (QRIS dan hari lain tidak dihitung); input Uang Fisik dan Keterangan | Otomatis + Manual | `test_halaman_menampilkan_total_tunai_hari_ini`, `TutupKasirModelTest::test_get_total_tunai_hanya_menjumlah_tunai_pada_tanggal_itu`, `test_get_total_tunai_nol_jika_tidak_ada_transaksi` | Sesuai | | Menunggu uji manual |
| BB-K02 | Pratinjau selisih | Ketik uang fisik T, T − 1.000, T + 1.000, lalu T − 5.000 | "Pas, tidak ada selisih" / "Kurang Rp 1.000" / "Lebih Rp 1.000"; selisih > 10% → kotak peringatan merah dan Keterangan "(wajib)" | Manual | — (pratinjau Alpine) | — | | Menunggu uji manual |
| BB-K03 | Uang pas | Uang fisik = T | Toast "Tutup kasir berhasil disimpan"; selisih 0 | Otomatis + Manual | `test_uang_pas_tersimpan_dengan_selisih_nol` | Sesuai | | Menunggu uji manual |
| BB-K04 | Selisih ≤ 10% tanpa / dengan keterangan | T − 1.000 tanpa keterangan; T + 1.000 dengan keterangan | Tersimpan; keterangan tidak wajib | Otomatis + Manual | `test_selisih_kecil_tanpa_keterangan_boleh_disimpan`, `test_selisih_kecil_dengan_keterangan_tersimpan` | Sesuai | | Menunggu uji manual |
| BB-K05 | Selisih tepat 10% | 17.100 dan 20.900 (T = 19.000), tanpa keterangan | Tersimpan; bukan anomali (tanpa badge "Anomali") | Otomatis + Manual | `test_tepat_sepuluh_persen_tidak_wajib_keterangan`, `test_batas_sepuluh_persen_saat_simpan` (lebih tepat 10%) | Sesuai | | Menunggu uji manual |
| BB-K06 | Selisih sedikit di atas 10% | 17.099 dan 20.901 (T = 19.000), tanpa keterangan | "Keterangan wajib diisi karena selisih lebih dari 10%"; tidak tersimpan | Otomatis + Manual | `test_batas_sepuluh_persen_saat_simpan` (kurang / lebih 10% lebih 1 rupiah), `TutupKasirModelTest::test_is_anomali` | Sesuai | | Menunggu uji manual |
| BB-K07 | Selisih > 10% tanpa keterangan | T − 5.000; keterangan kosong atau hanya spasi | "Keterangan wajib diisi karena selisih lebih dari 10%"; tidak tersimpan; tidak ada baris anomali di log | Otomatis + Manual | `test_selisih_besar_tanpa_keterangan_ditolak_dan_tidak_dicatat` | Sesuai | | Menunggu uji manual |
| BB-K08 | Selisih > 10% dengan keterangan | T − 5.000, keterangan `<b>Uang titipan</b>` (sekaligus BB-K15) | Toast sukses; data tersimpan dengan badge "Anomali"; baris "Anomali tutup kasir: selisih lebih dari 10%" di `storage/logs/laravel.log` | Otomatis + Manual | `test_selisih_besar_dengan_keterangan_tersimpan_dan_dicatat_anomali`, `test_data_anomali_ditandai_dan_keterangan_ter_escape` | Sesuai | | Menunggu uji manual |
| BB-K09 | Total kas 0 | Belum ada transaksi Tunai hari itu: uang fisik 0; lalu uang fisik 5.000 | Uang 0: tersimpan tanpa keterangan. Uang 5.000: keterangan wajib; dengan keterangan tersimpan sebagai anomali | Otomatis + Manual | `test_total_kas_nol_dan_uang_nol_tidak_anomali`, `test_total_kas_nol_dan_ada_uang_wajib_keterangan` | Sesuai | | Menunggu uji manual |
| BB-K10 | Uang fisik tidak valid | kosong, `abc`, `-1000`, `50000.5`, `2147483648`, `4294967296` (batas maksimal 2.147.483.647 sejak S3-06) | "Uang fisik wajib diisi" / "Uang fisik harus berupa angka"; isian lama tetap tampil; 2.147.483.647 diterima | Otomatis + Manual | `test_validasi_uang_fisik` (6 kasus), `test_pesan_error_tampil_di_halaman`, `test_uang_fisik_tepat_batas_maksimal_diterima`, `test_uang_fisik_di_atas_batas_maksimal_ditolak` | Sesuai | | Menunggu uji manual |
| BB-K11 | Keterangan terlalu panjang | 16.001 karakter; 16.000 karakter | 16.001: "Keterangan maksimal 16.000 karakter"; 16.000: tersimpan | Otomatis | `test_keterangan_lebih_dari_16000_karakter_ditolak` | Sesuai | — | Lulus |
| BB-K12 | Nilai dari form diabaikan | Kirim `total_kas=1`, `selisih=999`, `tanggal=2026-01-01` | Total kas, selisih, dan tanggal dihitung ulang server | Otomatis | `test_total_kas_dan_selisih_dari_form_diabaikan` | Sesuai | — | Lulus |
| BB-K13 | Tutup kasir dua kali di tanggal yang sama | Setelah BB-K05 tersimpan, buka lagi Tutup Kasir / kirim ulang form | Halaman menampilkan data tersimpan tanpa form; kirim ulang → toast kuning "Tutup kasir hari ini sudah dilakukan"; tetap 1 data | Otomatis + Manual | `test_tutup_kasir_kedua_di_hari_yang_sama_ditolak`, `test_setelah_ditutup_halaman_menampilkan_data_tanpa_form` | Sesuai | | Menunggu uji manual |
| BB-K14 | Tutup kasir hari berikutnya | Hari berikutnya | Boleh tutup kasir lagi | Otomatis | `test_hari_berikutnya_boleh_tutup_kasir_lagi` | Sesuai | — | Lulus |
| BB-K15 | Keterangan berisi kode HTML | Keterangan `<b>Uang titipan</b>` (selisih > 10%) | Tampil sebagai teks, tidak tebal | Otomatis + Manual | `test_data_anomali_ditandai_dan_keterangan_ter_escape` | Sesuai | | Menunggu uji manual |
| BB-K16 | Klik Simpan dua kali cepat | Form valid, klik Simpan 2× cepat | Tombol nonaktif setelah klik pertama; hanya 1 data | Manual | — | — | | Menunggu uji manual |
| BB-K17 | Uang fisik sangat besar (MySQL) | Uang fisik 3.000.000.000 + keterangan "Data uji BB-K17" | Ditolak dengan **pesan validasi** "Uang fisik harus berupa angka" di bawah input Uang Fisik, tanpa halaman error; tidak ada data tersimpan. Temuan T1 (kolom `selisih` INT bertanda lebih kecil dari batas validasi lama 4.294.967.295) **diperbaiki di S3-06**: batas uang fisik menjadi 2.147.483.647, sehingga selisih selalu muat di batas atas kolom. Bukti di MySQL tetap lewat uji manual | Otomatis + Manual | `test_uang_fisik_di_atas_batas_maksimal_ditolak`, `test_uang_fisik_tepat_batas_maksimal_diterima` (aturan validasi; SQLite tidak punya batas INT 32-bit) | Sesuai | | Menunggu uji manual |
| BB-K18 | Form tanpa token CSRF | Hapus `_token` lewat DevTools, Simpan | Halaman 419 "Page Expired"; tidak tersimpan | Manual | — (CSRF dimatikan Laravel saat test) | — | | Menunggu uji manual |

#### 2.10 Pengeluaran Operasional (SRS 4.1 SCP-005 c, 4.3.5, 6.1 e.3–4, 6.2 e.3)

| Kode | Skenario | Data uji | Hasil yang diharapkan | Cara uji | Test otomatis | Hasil otomatis | Hasil uji manual | Status |
|---|---|---|---|---|---|---|---|---|
| BB-P01 | Membuka form | Sidebar → Pengeluaran Operasional | Kategori Es Batu, Listrik, Gas, Kemasan, Lain-lain (belum ada yang terpilih); Tanggal terisi hari ini dan tidak bisa dipilih besok; label "Nominal" dengan prefix "Rp" | Otomatis + Manual | `test_form_menampilkan_input_dan_kategori` | Sesuai | | Menunggu uji manual |
| BB-P02 | Simpan pengeluaran valid | Es Batu / 15000 / hari ini / "Data uji BB-P02" | Toast "Pengeluaran berhasil dicatat"; form kosong lagi; `id_user` = admin | Otomatis + Manual | `test_pengeluaran_valid_tersimpan`, `test_id_user_dari_form_diabaikan` | Sesuai | | Menunggu uji manual |
| BB-P03 | Semua kategori | Kelima kategori | Semua tersimpan | Otomatis | `test_semua_kategori_bisa_disimpan` (5 kasus) | Sesuai | — | Lulus |
| BB-P04 | Keterangan kosong, tanggal lampau | Gas / 20000 / tanggal kemarin / (kosong) | Tersimpan; keterangan kosong | Otomatis + Manual | `test_keterangan_opsional_dan_tanggal_lampau_boleh` | Sesuai | | Menunggu uji manual |
| BB-P05 | Kategori tidak dipilih / di luar pilihan | (Pilih kategori); `Air Galon` lewat DevTools | "Kategori wajib dipilih" | Otomatis + Manual | `test_validasi_input` (kategori kosong, kategori di luar pilihan) | Sesuai | | Menunggu uji manual |
| BB-P06 | Nominal tidak valid (alur alternatif use case 4.3.5) | kosong, 0, −5000, 1500.5, `abc`, 4294967296 | "Nominal harus berupa angka positif" | Otomatis + Manual | `test_validasi_input` (6 kasus nominal) | Sesuai | | Menunggu uji manual |
| BB-P07 | Batas nominal | 1; 4.294.967.295 | Keduanya diterima | Otomatis | `test_nominal_batas_bawah_dan_atas_diterima` | Sesuai | — | Lulus |
| BB-P08 | Tanggal kosong / format salah / tidak ada | kosong, `22/12/2026`, `2026-02-31` | "Tanggal wajib diisi" | Otomatis | `test_validasi_input` (3 kasus tanggal) | Sesuai | — | Lulus |
| BB-P09 | Tanggal melebihi hari ini | Besok (hapus atribut `max` lewat DevTools) | "Tanggal tidak boleh melebihi hari ini"; batas hari menurut WIB | Otomatis + Manual | `test_validasi_input` (tanggal besok), `test_hari_ini_mengikuti_wib` | Sesuai | | Menunggu uji manual |
| BB-P10 | Panjang keterangan | 255 karakter; 256 karakter | 255 diterima; 256: "Keterangan maksimal 255 karakter" | Otomatis | `test_keterangan_tepat_255_karakter_boleh`, `test_validasi_input` (keterangan 256 karakter) | Sesuai | — | Lulus |
| BB-P11 | Semua input kosong | Kategori, Nominal, Tanggal dikosongkan, Simpan | "Kategori wajib dipilih", "Nominal harus berupa angka positif", "Tanggal wajib diisi" muncul sekaligus; tidak tersimpan | Otomatis + Manual | `test_semua_input_kosong_menampilkan_semua_pesan` | Sesuai | | Menunggu uji manual |
| BB-P12 | Isian lama setelah error + kode HTML | Gas / −1 / 20/12 / `Isi ulang <b>gas</b>` | Pesan nominal; kategori, tanggal, dan keterangan tetap terisi; keterangan tampil sebagai teks | Otomatis + Manual | `test_pesan_error_dan_isian_lama_tampil_di_form` | Sesuai | | Menunggu uji manual |
| BB-P13 | Klik Simpan dua kali cepat | Form valid, klik Simpan 2× cepat | Tombol nonaktif setelah klik pertama; hanya 1 data | Manual | — | — | | Menunggu uji manual |
| BB-P14 | Pengeluaran masuk laporan | Setelah BB-P02, buka Laporan Laba Rugi Harian | Biaya Operasional bertambah 15.000; baris "Data uji BB-P02" di Rincian Biaya Operasional | Manual | — (LaporanTest membuat data lewat model) | — | | Menunggu uji manual |

#### 2.11 Dashboard (SRS 4.1 SCP-005 d, 4.3.5, 6.2 e.4)

| Kode | Skenario | Data uji | Hasil yang diharapkan | Cara uji | Test otomatis | Hasil otomatis | Hasil uji manual | Status |
|---|---|---|---|---|---|---|---|---|
| BB-D01 | Ringkasan hari ini | Login admin setelah ada transaksi hari ini | Omzet hari ini (Tunai + QRIS), jumlah transaksi, menu terlaris dengan jumlah porsi; transaksi kemarin tidak dihitung | Otomatis + Manual | `test_dashboard_menampilkan_ringkasan_hari_ini` | Sesuai | | Menunggu uji manual |
| BB-D02 | Dashboard tanpa transaksi | Sebelum transaksi pertama hari itu | Omzet Rp 0, jumlah transaksi 0, "Belum ada data transaksi untuk periode ini" | Otomatis + Manual | `test_dashboard_kosong_menampilkan_angka_nol_dan_pesan` | Sesuai | | Menunggu uji manual |
| BB-D03 | Urutan menu terlaris | 6 menu terjual, dua menu seri | Maksimal 5 menu; seri diurutkan nama A–Z | Otomatis | `LaporanModelTest::test_menu_terlaris_maksimal_5_urut_jumlah_lalu_nama`, `test_menu_terlaris_kosong_jika_tidak_ada_penjualan` | Sesuai | — | Lulus |
| BB-D04 | Menu Hidden yang terjual | Americano terjual lalu diubah ke Hidden | Americano tetap masuk menu terlaris | Otomatis | `LaporanModelTest::test_menu_hidden_yang_terjual_tetap_masuk_menu_terlaris` | Sesuai | — | Lulus |

#### 2.12 Laporan Laba Rugi (SRS 4.1 SCP-005 e, 4.3.5, 4.6.5, 6.1 e.5, 6.2 e.4)

| Kode | Skenario | Data uji | Hasil yang diharapkan | Cara uji | Test otomatis | Hasil otomatis | Hasil uji manual | Status |
|---|---|---|---|---|---|---|---|---|
| BB-R01 | Laporan harian | Sidebar → Laporan Laba Rugi (harian hari ini) | Omzet, HPP, Biaya Operasional, Laba Bersih = Omzet − HPP − Biaya; Omzet dan Biaya sama dengan SQL 3.3; contoh: 1 Aren Latte + 5.000 → 19.000 / 6.399 / 5.000 / 7.601 | Otomatis + Manual | `test_laba_rugi_satu_aren_latte_dan_pengeluaran_5000` | Sesuai | | Menunggu uji manual |
| BB-R02 | Laba minus | Tambah pengeluaran Lain-lain lebih besar dari laba, keterangan "Data uji BB-R02" | Laba Bersih "−Rp X" berwarna merah | Otomatis + Manual | `test_laba_rugi_minus_ditampilkan_dengan_tanda_minus` | Sesuai | | Menunggu uji manual |
| BB-R03 | Periode tanpa transaksi, ada pengeluaran | Harian, tanggal acuan hari yang hanya punya pengeluaran (mis. tanggal lampau dari BB-P04 jika tidak ada transaksi hari itu) | "Belum ada data transaksi untuk periode ini"; Omzet 0, HPP 0, laba minus; rincian pengeluaran tetap tampil | Otomatis + Manual | `test_periode_tanpa_transaksi_tetapi_ada_pengeluaran` | Sesuai | | Menunggu uji manual |
| BB-R04 | Periode kosong sama sekali | Bulanan, tanggal acuan 2026-01-15 | "Belum ada data transaksi untuk periode ini"; Laba Rp 0; "Tidak ada pengeluaran operasional pada periode ini" | Otomatis + Manual | `test_periode_kosong_sama_sekali` | Sesuai | | Menunggu uji manual |
| BB-R05 | Laporan mingguan | Mingguan, tanpa tanggal | Periode Senin–Minggu minggu ini | Otomatis + Manual | `test_mingguan_senin_sampai_minggu` | Sesuai | | Menunggu uji manual |
| BB-R06 | Mingguan dengan acuan hari Minggu | Mingguan, tanggal acuan 2026-12-20 (Minggu) | Periode 14/12/2026 – 20/12/2026 (bukan minggu berikutnya); transaksi 13/12 dan 21/12 tidak dihitung | Otomatis | `test_mingguan_tanggal_acuan_hari_minggu` | Sesuai | — | Lulus |
| BB-R07 | Laporan bulanan bulan lalu | Bulanan, tanggal acuan di bulan lalu | Periode tanggal 1 s.d. akhir bulan itu | Otomatis + Manual | `test_bulanan_dengan_tanggal_acuan_bulan_lalu` | Sesuai | | Menunggu uji manual |
| BB-R08 | Harian dengan tanggal acuan | Harian, tanggal acuan kemarin | Hanya transaksi dan pengeluaran tanggal itu; input tanggal terisi | Otomatis + Manual | `test_harian_dengan_tanggal_acuan` | Sesuai | | Menunggu uji manual |
| BB-R09 | Tanggal acuan kosong / tepat hari ini | `?tanggal=` dan `?tanggal=` hari ini | Diterima, laporan hari ini tanpa pesan | Otomatis | `test_tanggal_acuan_kosong_dan_hari_ini_diterima` | Sesuai | — | Lulus |
| BB-R10 | Tanggal melebihi hari ini | Ubah `?tanggal=` di URL menjadi besok | Kembali ke laporan hari ini + toast "Tanggal tidak boleh melebihi hari ini" | Otomatis + Manual | `test_tanggal_melebihi_hari_ini_ditolak` | Sesuai | | Menunggu uji manual |
| BB-R11 | Tanggal format salah | `?tanggal=2026-02-31`, `22-12-2026`, `abc` | Kembali ke laporan hari ini + "Tanggal wajib diisi" | Otomatis + Manual | `test_tanggal_format_salah_ditolak` | Sesuai | | Menunggu uji manual |
| BB-R12 | Periode tidak dikenal (SRS 6.1 e.5) | `/admin/laporan/laba-rugi/tahunan` | Dianggap Harian | Otomatis | `test_periode_tidak_dikenal_dianggap_harian` | Sesuai | — | Lulus |
| BB-R13 | Menu terjual tanpa resep | Menu tanpa resep terjual dalam periode (mis. Kopi Uji dari uji Sprint 2) | HPP menu itu 0 + peringatan kuning "HPP [Nama Menu] dihitung 0 karena belum memiliki resep" | Otomatis + Manual | `test_menu_tanpa_resep_diberi_peringatan_dan_hpp_nol`, `LaporanModelTest::test_hpp_menu_tanpa_resep_dihitung_nol_dan_namanya_dilaporkan` | Sesuai | | Menunggu uji manual |
| BB-R14 | Pembulatan HPP | 3 Aren Latte + 2 Americano; takaran 0,50 / 0,49 × Rp 1 | 26.138 (dibulatkan sekali); ,50 ke atas, ,49 ke bawah | Otomatis | `LaporanModelTest::test_hpp_dijumlah_tepat_dulu_lalu_dibulatkan_sekali`, `test_hpp_setengah_rupiah_dibulatkan_ke_atas`, `test_hpp_satu_aren_latte_dari_resep_asli_adalah_6399` | Sesuai | — | Lulus |
| BB-R15 | HPP memakai harga beli saat ini (deviasi No 90) | 1 Americano; harga beli Biji Kopi 150 → 200 | HPP periode yang sama berubah 3.470 → 4.370 | Otomatis | `LaporanModelTest::test_hpp_memakai_harga_beli_saat_ini` | Sesuai | — | Lulus |
| BB-R16 | Keterangan pengeluaran berisi kode HTML | Keterangan `<script>alert(1)</script>` | Tampil sebagai teks, tidak ada pop-up | Otomatis | `test_keterangan_pengeluaran_berisi_html_di_escape` | Sesuai | — | Lulus |
| BB-R17 | Memilih periode (pilihPeriode) | Klik Harian / Mingguan / Bulanan, ubah input tanggal | Laporan dan teks periode berganti sesuai pilihan | Manual | — | — | | Menunggu uji manual |

#### 2.13 Ekspor PDF (SRS 4.1 SCP-005 f, 4.3.5, 5.1.2.1 d)

| Kode | Skenario | Data uji | Hasil yang diharapkan | Cara uji | Test otomatis | Hasil otomatis | Hasil uji manual | Status |
|---|---|---|---|---|---|---|---|---|
| BB-E01 | Tombol Ekspor PDF membawa periode | Mingguan + tanggal acuan, klik "Ekspor PDF" | PDF untuk periode dan tanggal acuan yang sama | Otomatis + Manual | `test_tombol_ekspor_pdf_membawa_periode_dan_tanggal` | Sesuai | | Menunggu uji manual |
| BB-E02 | Isi PDF sama dengan layar | Harian hari ini → Ekspor PDF | File `laporan-laba-rugi-harian-YYYY-MM-DD.pdf` terunduh; "Spera Coffee", periode, angka, rincian pengeluaran, catatan HPP, "Dicetak: … WIB" sama dengan layar | Otomatis + Manual | `test_ekspor_pdf_terunduh_dengan_angka_sama_dengan_layar` | Sesuai | | Menunggu uji manual |
| BB-E03 | Laba minus di PDF | Setelah BB-R02 | Laba "-Rp X" (tanda minus biasa), tidak ada "?" | Otomatis + Manual | `test_ekspor_pdf_laba_minus_memakai_tanda_minus_biasa` | Sesuai | | Menunggu uji manual |
| BB-E04 | PDF periode kosong, bulanan | Bulanan, tanggal acuan 2026-01-15 | "Belum ada data transaksi untuk periode ini"; nama file `…-bulanan-2026-01-01-sd-2026-01-31.pdf` | Otomatis + Manual | `test_ekspor_pdf_periode_kosong_dan_tanggal_acuan` | Sesuai | | Menunggu uji manual |
| BB-E05 | Peringatan menu tanpa resep di PDF | Sama dengan BB-R13 | Peringatan "HPP [Nama Menu] dihitung 0 karena belum memiliki resep" juga ada di PDF | Otomatis + Manual | `test_ekspor_pdf_peringatan_menu_tanpa_resep` | Sesuai | | Menunggu uji manual |
| BB-E06 | Tanggal salah saat ekspor | `…/pdf?tanggal=` besok / `2026-02-31` | Tidak ada file; kembali ke laporan + pesan tanggal | Otomatis + Manual | `test_ekspor_pdf_tanggal_salah_ditolak` | Sesuai | | Menunggu uji manual |
| BB-E07 | Periode tidak dikenal saat ekspor | `/admin/laporan/laba-rugi/tahunan/pdf` | PDF harian, nama file `…-harian-…` | Otomatis | `test_ekspor_pdf_periode_tidak_dikenal_dianggap_harian` | Sesuai | — | Lulus |
| BB-E08 | Tanpa folder `storage/fonts` | Folder font dompdf belum ada | PDF tetap jadi, folder tidak dibuat | Otomatis | `test_ekspor_pdf_jalan_tanpa_folder_storage_fonts` | Sesuai | — | Lulus |
| BB-E09 | File PDF bisa dibuka | Buka file BB-E02 di PDF reader | File terbuka, teks terbaca, A4 | Manual | — | — | | Menunggu uji manual |

#### 2.14 Hak akses Sprint 3 (SRS 5.1.3 b, d)

| Kode | Skenario | Data uji | Hasil yang diharapkan | Cara uji | Test otomatis | Hasil otomatis | Hasil uji manual | Status |
|---|---|---|---|---|---|---|---|---|
| BB-A01 | Tamu membuka halaman Sprint 3 | Tanpa login buka `/admin/tutup-kasir`, `/admin/pengeluaran/create`, `/admin/dashboard`, `/admin/laporan/laba-rugi`, `/admin/laporan/laba-rugi/harian/pdf` | Diarahkan ke halaman login | Otomatis + Manual | `TutupKasirTest::test_tamu_diarahkan_ke_login`, `PengeluaranTest::test_tamu_diarahkan_ke_login`, `LaporanTest::test_tamu_diarahkan_ke_login`, `test_ekspor_pdf_hak_akses` | Sesuai | | Menunggu uji manual |
| BB-A02 | Kasir membuka halaman Admin Sprint 3 | Login kasir1, buka alamat yang sama | Halaman 403 "Akses Ditolak"; kiriman form tidak menyimpan data | Otomatis + Manual | `TutupKasirTest::test_kasir_mendapat_403`, `PengeluaranTest::test_kasir_mendapat_403`, `LaporanTest::test_kasir_mendapat_403`, `test_ekspor_pdf_hak_akses` | Sesuai | | Menunggu uji manual |
| BB-A03 | Sidebar per role | Login admin, lalu kasir1 | Admin: "Tutup Kasir", "Pengeluaran Operasional", "Laporan Laba Rugi"; Kasir: tidak ada | Otomatis + Manual | `test_sidebar_admin_berisi_tutup_kasir_dan_kasir_tidak`, `test_sidebar_admin_berisi_pengeluaran_dan_kasir_tidak`, `test_sidebar_admin_berisi_laporan_dan_kasir_tidak` | Sesuai | | Menunggu uji manual |

#### 2.15 Non-fungsional Sprint 3 (SRS 5.1.2)

| Kode | Skenario | Cara mengukur | Hasil yang diharapkan | Cara uji | Test otomatis | Hasil otomatis | Hasil uji manual | Status |
|---|---|---|---|---|---|---|---|---|
| BB-N06 | Waktu laporan dan ekspor PDF (SRS 5.1.2.1 d) | DevTools → Network: Laporan Laba Rugi Bulanan dan Ekspor PDF bulanan di MySQL | ≤ 3 detik | Otomatis + Manual | `test_ekspor_pdf_satu_bulan_ramai_selesai_maksimal_3_detik` (880 transaksi + 60 pengeluaran, SQLite) | Sesuai (0,157 detik pada 2026-12-22) | | Menunggu uji manual |
| BB-N07 | Perpindahan menu Sprint 3 (SRS 5.1.2 b) | DevTools → Network, kolom "Load": Tutup Kasir, Pengeluaran Operasional, Laporan Laba Rugi | ≤ 1,5 detik | Manual | — | — | | Menunggu uji manual |
| BB-N08 | Tampilan tablet | DevTools → Toggle device, lebar 768–1279 px pada empat halaman Sprint 3 | Form, kartu ringkasan, dan tabel laporan tetap terbaca dan bisa dipakai | Manual | — | — | | Menunggu uji manual |

#### 2.16 Ringkasan black box Sprint 3

| Fitur | Jumlah skenario | Otomatis saja | Otomatis + Manual | Manual saja | Lulus otomatis | Menunggu uji manual |
|---|---|---|---|---|---|---|
| Tutup Kasir | 18 | 3 | 12 | 3 | 15 | 15 |
| Pengeluaran Operasional | 14 | 4 | 8 | 2 | 12 | 10 |
| Dashboard | 4 | 2 | 2 | 0 | 4 | 2 |
| Laporan Laba Rugi | 17 | 6 | 10 | 1 | 16 | 11 |
| Ekspor PDF | 9 | 2 | 6 | 1 | 8 | 7 |
| Hak akses | 3 | 0 | 3 | 0 | 3 | 3 |
| Non-fungsional | 3 | 0 | 1 | 2 | 1 | 3 |
| **Jumlah** | **68** | **17** | **42** | **9** | **59** | **51** |

"Lulus otomatis" = test otomatisnya lulus. Skenario itu baru dianggap selesai setelah bagian manualnya
diuji (kolom Status).

#### 2.17 Catatan pencocokan dengan SRS dan PRD

1. SRS 6.1 e.5 dan 6.2 e.4 (periode laporan) belum punya tabel di PRD bagian 6; aturannya tercatat di
   PRD 4.5 poin 2 dan 5 serta 5.6. Skenarionya diuji di BB-R04, BB-R09–R12, BB-E07.
2. SRS 6.2 e.4 meminta "periode laporan wajib dipilih", sedangkan aplikasi memakai Harian jika
   periode kosong atau tidak dikenal (BB-R12, BB-E07). Dicatat sebagai deviasi baru di PROGRESS.
3. Peringatan merah pada use case 4.3.5 berupa pratinjau Alpine, sehingga hanya diuji manual (BB-K02).
4. Temuan T1 (BB-K17) tidak bisa dibuktikan feature test, karena database uji SQLite menyimpan
   bilangan bulat 64-bit. Diperbaiki di S3-06: batas uang fisik 2.147.483.647; feature test
   membuktikan aturan validasinya, bukti di MySQL lewat uji manual BB-K17.

---

### 3. Panduan uji manual Sprint 3 (untuk Ridho)

#### 3.1 Persiapan
1. Laragon menyala; `php artisan serve`; hasil `npm run build` sudah ada di `public/build`.
2. Buka DevTools (F12) untuk BB-K18, BB-P05, BB-P09, BB-N06–N08.
3. Buka `storage/logs/laravel.log` di VS Code untuk BB-K08.
4. Hanya **satu tutup kasir per tanggal**. Untuk menguji beberapa skenario yang menyimpan data di hari
   yang sama, baris tutup kasir hari ini dihapus dulu dengan SQL 3.3 (**hanya database lokal**).

#### 3.2 Urutan uji
1. **Sebelum transaksi pertama hari itu** (jika sudah ada transaksi hari ini, lewati dan lakukan di
   awal hari berikutnya):
   1. Login admin: BB-D02.
   2. Tutup Kasir: BB-K09 (uang 0 → simpan; hapus baris dengan SQL 3.3; uang 5.000 tanpa keterangan
      → pesan; dengan keterangan → simpan; hapus baris lagi).
2. **Hak akses:** BB-A01 (tanpa login), lalu login kasir1: BB-A02, BB-A03 (bagian kasir).
3. **Siapkan transaksi:** sebagai kasir1, jual 1 Aren Latte Tunai uang pas (Rp 19.000). Logout,
   login admin. Catat T = Total Tunai Seharusnya. Jika T bukan 19.000 (ada transaksi Tunai lain hari
   ini), hitung ulang angka uji: tepat 10% = T − T/10 dan T + T/10; sedikit di atas = 1 rupiah lebih
   jauh dari T.
4. **Tutup Kasir tanpa menyimpan:** BB-A03 (bagian admin), BB-K01, BB-K02, BB-K10, BB-K07, BB-K06,
   BB-K18, BB-K17 (catat yang tampil; tidak ada data tersimpan).
5. **Tutup Kasir dengan menyimpan** (setelah setiap langkah, hapus baris hari ini dengan SQL 3.3,
   kecuali disebut lain):
   1. BB-K05 (17.100), lalu BB-K13 tanpa menghapus baris; hapus baris.
   2. BB-K05 (20.900).
   3. BB-K08 dengan keterangan `<b>Uang titipan</b>` (sekaligus BB-K15); cek `laravel.log`.
   4. BB-K04 (dua kali, hapus baris di antaranya).
   5. BB-K16.
   6. BB-K03 (biarkan tersimpan sebagai data akhir hari).
6. **Pengeluaran:** BB-P01, BB-P05, BB-P06, BB-P09, BB-P11, BB-P12, BB-P02, BB-P04, BB-P13.
7. **Dashboard:** BB-D01.
8. **Laporan Laba Rugi:** BB-R01 (cocokkan Omzet dan Biaya dengan SQL 3.3), BB-P14, BB-R08, BB-R05,
   BB-R07, BB-R04, BB-R03, BB-R10, BB-R11, BB-R13 (jika ada menu tanpa resep yang terjual), BB-R17,
   lalu BB-R02 (pengeluaran besar "Data uji BB-R02").
9. **Ekspor PDF:** BB-E01, BB-E02 sambil mengukur BB-N06, BB-E03, BB-E04, BB-E05, BB-E06, BB-E09.
10. **Non-fungsional:** BB-N07, BB-N08.
11. **Bersihkan data uji** (opsional, SQL 3.3, hanya database lokal).

#### 3.3 SQL bantu (phpMyAdmin, database `db_pos_rpl`)

Melihat tutup kasir dan pengeluaran:
```sql
SELECT * FROM tutup_kasir ORDER BY tanggal DESC LIMIT 5;
SELECT * FROM pengeluaran_operasional ORDER BY id_pengeluaran DESC LIMIT 10;
```

Mencocokkan Omzet dan Biaya Operasional hari ini untuk BB-R01:
```sql
SELECT SUM(total) AS omzet, COUNT(*) AS jumlah_transaksi
FROM transaksi WHERE DATE(tanggal) = CURDATE();

SELECT SUM(jumlah) AS biaya_operasional
FROM pengeluaran_operasional WHERE tanggal = CURDATE();
```

> **PERINGATAN: dua perintah di bawah ini HANYA untuk database lokal (Laragon). JANGAN dijalankan
> di hosting.** Perintah ini menghapus data dan tidak bisa dibatalkan.

Menghapus tutup kasir hari ini agar skenario berikutnya bisa disimpan lagi:
```sql
DELETE FROM tutup_kasir WHERE tanggal = CURDATE();
```

Membersihkan pengeluaran hasil uji (keterangan berawalan "Data uji"):
```sql
DELETE FROM pengeluaran_operasional WHERE keterangan LIKE 'Data uji%';
```

Transaksi hasil uji tidak dihapus. Jangan memakai `migrate:fresh` dan jangan menjalankan ulang seeder.

#### 3.4 Screenshot yang diambil
- Hasil `php artisan test --testdox` (bagian TutupKasir, Pengeluaran, Laporan)
- BB-K02 (pratinjau Lebih/Kurang/Pas dan kotak merah), BB-K06/BB-K07 (pesan keterangan), BB-K08
  (badge Anomali + baris `laravel.log`), BB-K13 (toast kuning), BB-K17 (pesan validasi setelah perbaikan S3-06)
- BB-P01, BB-P11 (semua pesan), BB-P02 (toast)
- BB-D01, BB-D02
- BB-R01, BB-R02 (laba minus merah), BB-R04, BB-R06/BB-R05 (periode mingguan), BB-R10 (toast tanggal)
- BB-E02 dan BB-E03 (file PDF terbuka)
- BB-A02 (403), BB-N06 (tab Network), BB-N08 (tablet)

Setelah uji manual, isi kolom **Hasil uji manual** dan ubah **Status** menjadi `Lulus` / `Gagal` +
keterangan. Temuan gagal dicatat di catatan deviasi/temuan `PROGRESS.md`.

---

## S3-07 — Pembayaran QRIS Midtrans Sandbox (permintaan dosen di luar SRS)

Tanggal uji otomatis: 2026-12-23 · Branch: `sprint3-midtrans`
Lingkungan: PHP 8.3.30, Laravel 13, PHPUnit 12.5, database uji SQLite `:memory:`.
Semua permintaan ke Midtrans dipalsukan dengan `Http::fake()` + `Http::preventStrayRequests()`;
test memakai key palsu, `phpunit.xml` memaksa `MIDTRANS_AKTIF=false` dan key kosong untuk test lain.

### 1. White box

#### 1.1 Hasil `php artisan test`

```
Tests: 465 passed (1953 assertions)
```

| File test | Jumlah test | Yang diuji |
|---|---|---|
| File test Sprint 1–3 (tidak diubah) | 401 | Tetap lulus |
| `tests/Feature/MidtransQRISTest.php` | 64 | Pengaturan `.env`, charge ke alamat sandbox dengan total server, klik berulang, Midtrans tidak merespons / 401 / 500, cek status (menunggu, lunas, galat, kedaluwarsa, batal, 404), verifikasi lunas dan `gross_amount` teks, satu pembayaran satu transaksi, stok habis setelah lunas + coba simpan lagi, blokir keranjang/Tunai, Batal, lepas paksa 5 menit, key tidak sampai ke browser/log, tampilan layar QR, mode mati |
| **Jumlah** | **465** | **1953 assertions, semua lulus** |

Jumlah test sudah termasuk data provider. Logika JavaScript layar QR (jeda 10/20 detik, berhenti saat tab
tidak terlihat, satu pengecekan sekaligus, konfirmasi otomatis, salin tautan) tidak bisa diuji PHPUnit,
sehingga diuji manual (BB-Q04, BB-Q08, BB-Q09). Basis path function S3-07 belum dihitung (Sprint 4).

### 2. Black box

Kolom dan aturan status sama dengan Sprint 3 bagian 2. Skenario dijalankan sebagai Kasir (`kasir1`) dengan
`MIDTRANS_AKTIF=true` dan Server Key Sandbox, kecuali disebutkan lain. Contoh: 1 Aren Latte (Rp 19.000).

#### 2.18 QRIS Midtrans Sandbox (di luar SRS; menyentuh SCP-002 g–i, 4.3.2, 4.6.2, 6.2 b.3–5)

| Kode | Skenario | Data uji | Hasil yang diharapkan | Cara uji | Test otomatis | Hasil otomatis | Hasil uji manual | Status |
|---|---|---|---|---|---|---|---|---|
| BB-Q01 | Layar QR tampil | 1 Aren Latte → Bayar → QRIS | Gambar QR, Total Tagihan Rp 19.000, "Berlaku sampai HH:mm WIB" (15 menit), "Menunggu pembayaran…", "Salin Tautan QR", "Batal"; tanpa tombol konfirmasi manual; charge ke `api.sandbox.midtrans.com` dengan total dari server | Otomatis + Manual | `test_proses_qris_membuat_tagihan_sandbox_dengan_total_dari_server`, `test_layar_qr_midtrans_berisi_semua_bagian`, `test_cek_status_menunggu` | Sesuai | QR tampil (cek browser Ridho, 2026-12-23) | Lulus |
| BB-Q02 | Dibayar di QRIS Simulator → struk otomatis | Salin tautan QR → QRIS Simulator → Pay, tab POS tetap terbuka | Dalam ±10 detik "Pembayaran diterima, menyimpan transaksi…", lalu struk QRIS + toast "Transaksi berhasil disimpan" tanpa klik apa pun | Otomatis + Manual | `test_cek_status_lunas_tidak_menyimpan_transaksi`, `test_konfirmasi_lunas_menyimpan_transaksi_dan_mengurangi_stok` | Sesuai | Dibayar di QRIS Simulator, struk muncul otomatis (cek browser Ridho, 2026-12-23) | Lulus |
| BB-Q03 | Data tersimpan setelah lunas | Setelah BB-Q02, cek phpMyAdmin | 1 baris `transaksi` (total 19.000, metode QRIS, id_user kasir), detail sesuai keranjang, stok bahan berkurang sesuai resep; order *settlement* di dashboard Midtrans | Otomatis + Manual | `test_konfirmasi_lunas_menyimpan_transaksi_dan_mengurangi_stok` | Sesuai | | Menunggu uji manual |
| BB-Q04 | Salin Tautan QR | Klik "Salin Tautan QR"; ulangi di browser yang menolak clipboard (mis. alamat `http://` bukan localhost) | Toast "Tautan QR disalin"; jika ditolak, kotak "Salin tautan QR secara manual" berisi tautan yang langsung terpilih | Manual | — (JavaScript) | — | | Menunggu uji manual |
| BB-Q05 | Batal | (a) Batal saat menunggu; (b) bayar di Simulator lalu langsung Batal sebelum struk muncul; (c) `cancel`/`deny`/`failure` dari Midtrans | (a) Tagihan dibatalkan di Midtrans, toast "Pembayaran QRIS dibatalkan", keranjang tetap; (b) transaksi disimpan, struk tampil; (c) "Pembayaran QRIS dibatalkan" | Otomatis + Manual | `test_batal_saat_menunggu_membatalkan_tagihan_di_midtrans`, `test_batal_saat_sudah_lunas_menyimpan_transaksi`, `test_cek_status_batal_dari_midtrans` (3 kasus) | Sesuai | | Menunggu uji manual |
| BB-Q06 | Keranjang dan Tunai diblokir | Saat menunggu, coba tambah menu / + / − / hapus / bayar Tunai (lewat tab lain) | "Selesaikan atau batalkan pembayaran QRIS terlebih dahulu"; keranjang tidak berubah | Otomatis + Manual | `test_keranjang_dan_tunai_diblokir_selama_tagihan_berjalan` | Sesuai | | Menunggu uji manual |
| BB-Q07 | Klik QRIS berulang | Klik QRIS 2× cepat; kirim ulang form QRIS | Tombol QRIS nonaktif setelah klik pertama; hanya 1 tagihan (1 order di dashboard) | Otomatis + Manual | `test_klik_qris_berulang_tidak_membuat_tagihan_baru`, `test_tombol_qris_dinonaktifkan_setelah_diklik_saat_midtrans_aktif` | Sesuai | | Menunggu uji manual |
| BB-Q08 | Halaman dibuka ulang / browser ditutup saat menunggu | Refresh halaman; tutup browser, bayar di Simulator, buka lagi `/transaksi` | Modal QR muncul lagi dan langsung mengecek; jika sudah dibayar, struk muncul | Otomatis + Manual | `test_layar_qr_midtrans_berisi_semua_bagian` (modal terbuka) | Sesuai | | Menunggu uji manual |
| BB-Q09 | Jeda pengecekan | DevTools → Network, filter `qris/status`; pindah tab ±30 detik; matikan jaringan 3× | Permintaan tiap 10 detik; tidak ada permintaan saat tab tersembunyi, langsung cek saat kembali; setelah 3 kali gagal jeda 20 detik; tidak ada dua permintaan bersamaan | Manual | — (JavaScript) | — | | Menunggu uji manual |
| BB-Q10 | QR kedaluwarsa | Buat QR, tunggu > 15 menit tanpa membayar | "QR kedaluwarsa, silakan pilih QRIS lagi" hanya setelah Midtrans menyatakan `expire` (jam server saja tidak cukup); keranjang tetap, bisa pilih QRIS lagi | Otomatis + Manual | `test_kedaluwarsa_hanya_jika_midtrans_menyatakan_expire`, `test_konfirmasi_saat_kedaluwarsa` | Sesuai | | Menunggu uji manual |
| BB-Q11 | Stok habis setelah pelanggan membayar | Saat menunggu, admin menurunkan stok Susu UHT ke 5 lewat Kelola Bahan Baku; bayar di Simulator; lalu kembalikan stok dan klik "Coba Simpan Lagi"; ulangi dengan Batal | "Pembayaran sudah diterima, tetapi stok Susu UHT tidak mencukupi. Tambah stok lalu coba simpan lagi" + tombol "Coba Simpan Lagi"; tidak ada transaksi, stok tidak minus, baris log "QRIS lunas tetapi transaksi gagal disimpan". Setelah stok ditambah: struk. Batal: log "QRIS lunas dibatalkan kasir, perlu refund manual" | Otomatis + Manual | `test_stok_habis_setelah_lunas_lalu_coba_simpan_lagi`, `test_batal_setelah_gagal_simpan_dicatat_perlu_refund`, `test_layar_qr_setelah_gagal_simpan_mulai_dengan_pesan`, `test_menu_hidden_saat_menunggu_tetap_di_keranjang_dan_gagal_disimpan` | Sesuai | | Menunggu uji manual |
| BB-Q12 | Satu pembayaran satu transaksi | Setelah lunas, buka POS di dua tab bersamaan / kirim ulang konfirmasi | Tetap 1 transaksi; tab kedua menuju struk yang sama atau "Metode pembayaran wajib dipilih" | Otomatis + Manual | `test_satu_pembayaran_hanya_satu_transaksi`, `test_konfirmasi_ditolak_jika_belum_lunas`, `test_konfirmasi_tanpa_tagihan_ditolak` | Sesuai | | Menunggu uji manual |
| BB-Q13 | Data Midtrans tidak cocok | `gross_amount` "19001.00", "18999.99", "19000.50"; order_id lain; `payment_type` bukan qris; harga menu diubah saat menunggu | "Pembayaran QRIS tidak sesuai dengan keranjang"; tidak tersimpan. `gross_amount` teks dibandingkan persis ("19000.00" = 19.000; "1.9e4", "019000.00", "19000.001" ditolak) | Otomatis | `test_konfirmasi_ditolak_jika_data_midtrans_tidak_cocok` (5 kasus), `test_gross_amount_teks_dibandingkan_dengan_benar` (16 kasus), `test_harga_berubah_setelah_tagihan_dibuat_tidak_disimpan` | Sesuai | — | Lulus |
| BB-Q14 | Midtrans tidak merespons | Charge putus / HTTP 500; cek status, konfirmasi, dan Batal saat putus; keranjang kosong | "Midtrans tidak merespons, coba lagi atau gunakan Tunai"; "Gagal mengecek status, mencoba lagi…"; "Midtrans tidak merespons, pembayaran QRIS belum dibatalkan. Coba lagi"; tagihan tetap; keranjang kosong → "Keranjang masih kosong" tanpa menghubungi Midtrans | Otomatis | `test_midtrans_tidak_merespons_saat_membuat_tagihan`, `test_server_error_midtrans_dianggap_tidak_merespons`, `test_cek_status_galat_saat_midtrans_tidak_merespons`, `test_konfirmasi_saat_midtrans_tidak_merespons`, `test_batal_saat_midtrans_tidak_merespons_tagihan_tetap`, `test_keranjang_kosong_tidak_membuat_tagihan` | Sesuai | — | Lulus |
| BB-Q15 | Server Key ditolak (401) | Isi `.env` lokal dengan key salah, pilih QRIS | "Server Key Midtrans ditolak, periksa pengaturan MIDTRANS_SERVER_KEY"; tidak kembali ke konfirmasi manual; log "Midtrans gagal" tanpa isi key | Otomatis + Manual | `test_key_ditolak_midtrans_menampilkan_pesan_tanpa_kembali_ke_manual` | Sesuai | | Menunggu uji manual |
| BB-Q16 | Server Key kosong / awalan berbeda | `MIDTRANS_AKTIF=true`, key kosong; key berawalan `Mid-server-` | Kosong: QRIS manual + log "Midtrans tidak dipakai: MIDTRANS_SERVER_KEY kosong…"; awalan `Mid-server-` tetap dipakai | Otomatis + Manual | `test_key_kosong_kembali_manual_dan_dicatat_di_log`, `test_key_berawalan_mid_server_juga_dipakai` | Sesuai | | Menunggu uji manual |
| BB-Q17 | Tagihan tidak ditemukan (404) | Midtrans menjawab 404 saat cek status, konfirmasi, atau Batal | Tagihan dilepas, "Tagihan QRIS tidak ditemukan di Midtrans, silakan pilih QRIS lagi", log, keranjang tetap dan bisa diubah | Otomatis | `test_tagihan_tidak_ditemukan_saat_cek_status_dilepas`, `test_tagihan_tidak_ditemukan_saat_konfirmasi_dan_batal_dilepas` | Sesuai | — | Lulus |
| BB-Q18 | Lepas paksa tanpa jawaban Midtrans | QR berlaku s.d. 14:15; Midtrans putus / 401; Batal pukul 14:20:00 lalu 14:20:01 | 14:20:00 tagihan tetap; 14:20:01 dilepas, "Tagihan QRIS dilepas tanpa jawaban Midtrans. Cek order di dashboard Midtrans", log berisi order_id dan total, keranjang tetap | Otomatis | `test_batal_melepas_tagihan_lima_menit_setelah_batas_berlaku` (2 kasus) | Sesuai | — | Lulus |
| BB-Q19 | Midtrans dimatikan | `MIDTRANS_AKTIF=false`; juga saat tagihan sedang berjalan | Modal QRIS sama seperti S2-02 ("Silakan scan QRIS di meja" + "Konfirmasi Pembayaran Diterima"); tidak menghubungi Midtrans; keranjang tidak diblokir | Otomatis + Manual | `test_midtrans_mati_qris_tetap_manual_tanpa_menghubungi_midtrans`, `test_midtrans_mati_tampilan_qris_tetap_seperti_sebelumnya`, `test_midtrans_dimatikan_saat_tagihan_berjalan_kembali_ke_manual` | Sesuai | | Menunggu uji manual |
| BB-Q20 | Keamanan key dan alamat | View Source halaman POS, respons `qris/status` di Network, `laravel.log`; tamu membuka `/transaksi/qris/status` | Server Key tidak muncul di mana pun; semua permintaan hanya ke `https://api.sandbox.midtrans.com`; tamu diarahkan ke login | Otomatis + Manual | `test_server_key_tidak_dikirim_ke_browser`, `test_semua_permintaan_hanya_ke_alamat_sandbox`, `test_tamu_tidak_bisa_cek_status`, `test_cek_status_tanpa_tagihan` | Sesuai | | Menunggu uji manual |
| BB-Q21 | Gambar QR gagal dimuat | DevTools → Network → Block request URL gambar QR, refresh | Kotak "Gambar QR gagal dimuat" + "Salin tautan QR untuk dibuka di QRIS Simulator."; tidak kosong | Manual | — (event `error` gambar) | — | | Menunggu uji manual |
| BB-Q22 | Tampilan tablet | DevTools → Toggle device, lebar 768–1279 px, layar QR terbuka | Gambar QR, total, status, dan tombol terbaca; tombol membungkus rapi | Manual | — | — | | Menunggu uji manual |
| BB-Q23 | Demo di hosting | `https://sperapos.freehosting.dev` dengan `.env` hosting terisi (DEPLOY 10.3–10.5) | Sama dengan BB-Q01–Q03 di hosting; struk muncul sekitar 10 detik setelah Pay | Manual | — | — | | Menunggu uji manual |

#### 2.19 Ringkasan black box S3-07

| Fitur | Jumlah skenario | Otomatis saja | Otomatis + Manual | Manual saja | Lulus otomatis | Status Lulus | Menunggu uji manual |
|---|---|---|---|---|---|---|---|
| QRIS Midtrans Sandbox | 23 | 4 | 14 | 5 | 18 | 6 (4 otomatis saja + BB-Q01, BB-Q02) | 17 |

#### 2.20 Catatan pencocokan

1. S3-07 adalah permintaan dosen di luar SRS; SRS 2.5 / PRD 1 masih menyebut QRIS statis dengan
   konfirmasi manual. Perbedaan dicatat di PROGRESS No 103–114.
2. Tidak ada peringatan "Mode uji coba" di layar (dihapus atas keputusan Ridho). Risiko membayar QR
   sandbox dengan aplikasi asli dicatat di PROGRESS No 114 dan DEPLOY 10.
3. Feature test tidak menghubungi Midtrans sungguhan; bukti koneksi nyata lewat BB-Q01–Q03 dan BB-Q23.

### 3. Panduan uji manual S3-07 (untuk Ridho)

#### 3.1 Persiapan
1. Ridho sendiri mengisi `.env` lokal: `MIDTRANS_AKTIF=true` dan `MIDTRANS_SERVER_KEY` (key Sandbox,
   izin Core API (Write) dan Cancel transaction (Write), lihat DEPLOY 10.1). Jika config pernah di-cache:
   `php artisan config:clear`.
2. `npm run build` sudah dijalankan; buka DevTools (F12) untuk BB-Q09, BB-Q20, BB-Q21, BB-Q22.
3. Siapkan tab QRIS Simulator: `https://simulator.sandbox.midtrans.com/v2/qris/index`.
4. **QR sandbox jangan dibayar dengan aplikasi e-wallet atau m-banking asli.**

#### 3.2 Urutan uji
1. BB-Q03 (cek data dari transaksi BB-Q02), BB-Q04, BB-Q07, BB-Q06, BB-Q09, BB-Q22, BB-Q20.
2. BB-Q05 (a), lalu (b).
3. BB-Q08 (refresh, lalu tutup browser → bayar → buka lagi).
4. BB-Q11 (perlu login admin di browser lain untuk mengubah stok; kembalikan stok sesudahnya).
5. BB-Q12, BB-Q21, BB-Q10 (tunggu > 15 menit).
6. BB-Q15 dan BB-Q16 (ubah key di `.env` lokal, kembalikan sesudahnya).
7. BB-Q19 (`MIDTRANS_AKTIF=false`, kembalikan sesudahnya).
8. BB-Q23 di hosting (DEPLOY 10).

#### 3.3 Screenshot yang diambil
- BB-Q01 (layar QR), BB-Q02 (QRIS Simulator + struk), BB-Q03 (phpMyAdmin + dashboard Midtrans)
- BB-Q04 (toast), BB-Q06 (pesan blokir), BB-Q09 (tab Network), BB-Q11 (pesan + "Coba Simpan Lagi")
- Hasil `php artisan test --filter=MidtransQRISTest`

Setelah uji manual, isi kolom **Hasil uji manual** dan ubah **Status** menjadi `Lulus` / `Gagal` +
keterangan. Temuan gagal dicatat di `PROGRESS.md`.
