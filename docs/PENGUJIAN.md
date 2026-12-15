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
