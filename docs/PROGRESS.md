# PROGRESS — Spera POS

Dokumen pelacakan pengerjaan. Diperbarui setelah setiap tugas selesai dan disetujui Ridho.
Isi dokumen ini menjadi bahan laporan RPL: Sprint Planning, Implementasi Sprint, dan Review Sprint.

**Sprint aktif: SPRINT 1 — Autentikasi Sistem (SCP-001) dan Mengelola Data Menu (SCP-003)**

Status: `Belum` · `Dikerjakan` · `Selesai`

---

## Sprint 1

| ID | Tugas | Acuan SRS | Branch | Status | Tanggal selesai |
|---|---|---|---|---|---|
| S1-01 | Setup project: Laravel 13, koneksi `db_pos_rpl`, Tailwind v4, Alpine.js, font, Lucide, repo GitHub `anggito-pos-rpl` | 3.3, batasan 2.5 b–c | sprint1-setup | Selesai | 2026-12-16 |
| S1-02 | Implementasi database: migration 9 tabel sesuai ERD, model + relasi, seeder akun, kategori, menu, `storage:link` | 4.5.1 ERD, 6.1 | sprint1-database | Selesai | 2026-12-16 |
| S1-03 | Layout dan komponen UI: layout app (sidebar + topbar), komponen button, card, badge, input, toast, modal, halaman 403 | 3.1, 5.1.1 | sprint1-layout | Selesai | 2026-12-16 |
| S1-04 | Autentikasi: login dengan role, blokir 3x/5 menit, logout, middleware role, Dashboard Admin dan Kasir | 4.1 SCP-001 a–e, 4.3.1, 5.1.3 a–d, 6.1 a, 6.2 a | sprint1-auth | Selesai | 2026-12-16 |
| S1-05 | Kelola Data Menu: daftar, tambah (upload gambar), ubah, hapus + cek riwayat transaksi, status Hidden | 4.1 SCP-003 a–e, 4.3.3, 5.1.3 e, 6.1 c, 6.2 c | sprint1-menu | Selesai | 2026-12-16 |
| S1-06 | Pengujian: feature test autentikasi dan menu (white box) + daftar skenario black box | Pertemuan 14 | sprint1-testing | Selesai (otomatis); uji manual menyusul | 2026-12-16 |

### Hasil test
| Tanggal | Perintah | Hasil |
|---|---|---|
| 2026-12-16 | `php artisan test` | S1-01: 2 test, 2 assertions, lulus |
| 2026-12-16 | `php artisan test` | S1-02: 7 test, 19 assertions, lulus |
| 2026-12-16 | `php artisan test` | S1-03: 21 test, 77 assertions, lulus |
| 2026-12-16 | `php artisan test` | S1-04: 50 test, 181 assertions, lulus |
| 2026-12-16 | `php artisan test` | S1-05: 96 test, 384 assertions, lulus (sebelum perbaikan bug tombol Hapus: 96 test, 1 gagal) |
| 2026-12-16 | `php artisan test` | S1-06: 98 test, 394 assertions, lulus (+2 test: session dibuat ulang setelah login, nama menu HTML ter-escape) |

### Skenario black box Sprint 1 (rincian di `docs/PENGUJIAN.md`)
| No | Skenario | Hasil yang diharapkan | Status |
|---|---|---|---|
| 1 | SCP-001 Login: BB-L01–L20 (20 skenario) | Sesuai SRS 6.1 a / 6.2 a (rincian di `docs/PENGUJIAN.md` 2.1) | 18 lulus otomatis; 18 menunggu uji manual (2 di antaranya manual saja) |
| 2 | SCP-003 Kelola Data Menu: BB-M01–M24 (24 skenario) | Sesuai SRS 6.1 c / 6.2 c (rincian di `docs/PENGUJIAN.md` 2.2) | 23 lulus otomatis; 21 menunggu uji manual (1 di antaranya manual saja) |
| 3 | Non-fungsional: BB-N01–N03 (3 skenario) | PRD 7 (rincian di `docs/PENGUJIAN.md` 2.3) | 1 lulus otomatis; 3 menunggu uji manual |
| 4 | White box basis path: `login()` V(G)=6, `destroy()` V(G)=3 | Semua jalur independen teruji (`docs/PENGUJIAN.md` 1.2) | 9/9 jalur lulus |

### Catatan deviasi (beda dengan SRS / class diagram / ERD)
Setiap perbedaan dicatat di sini, karena akan dibahas di Review Sprint.

| No | Bagian | Di SRS | Di coding | Alasan | Tindakan (SRS disesuaikan / coding diperbaiki) |
|---|---|---|---|---|---|
| 1 | Konfigurasi (S1-01) | Tidak diatur | Zona waktu `Asia/Jakarta` di `config/app.php`; font Plus Jakarta Sans dimuat lokal dari npm (`@fontsource-variable/plus-jakarta-sans`), bukan CDN | Catatan konfigurasi, bukan deviasi SRS. Waktu transaksi/laporan harus WIB; font lokal tidak bergantung server luar | Tidak perlu tindakan |
| 2 | Tipe data (class diagram 4.5.2.2, 4.5.2.3) | harga, total, subtotal, harga_beli, stok, jumlah_bahan bertipe float | Uang `int unsigned`; stok, stok_minimum, jumlah_bahan `decimal(10,2)` | SRS 6.1 c.3: "angka bulat positif dalam rupiah"; decimal menyimpan pecahan stok secara presisi | Dipertahankan, dibahas di Review Sprint |
| 3 | Hapus menu yang punya riwayat (use case 4.3.3, validasi 6.2 c.5) | Penghapusan ditolak, admin disarankan mengubah status ke Hidden | (S1-05) Otomatis `ubahStatusHidden(id)` → `setStatus('Hidden')`, pesan "Menu tidak dapat dihapus karena masih ada di riwayat transaksi. Status menu diubah menjadi 'Hidden'." | Mengikuti sequence 4.6.3 dan activity 4.4.3 (keputusan Ridho) | Use case 4.3.3 dan 6.2 c.5 disesuaikan saat revisi SRS |
| 4 | Blokir login (sequence 4.6.1) | User punya isTerblokir(), resetPercobaanGagal(), tambahPercobaanGagal(), setBlokir() | (S1-04) RateLimiter Laravel dibungkus `cekBlokirLogin()` dan `catatPercobaanGagal()` di AuthController | ERD users tidak punya kolom percobaan gagal; RateLimiter tidak mengubah tabel | Dipertahankan |
| 5 | Teks notifikasi menu (activity 4.4.3) | "Data menu berhasil ditambahkan / diubah / dihapus" | "Menu berhasil ditambahkan / diupdate / dihapus" | Mengikuti use case 4.3.3 dan sequence 4.6.3 | Activity diagram disesuaikan |
| 6 | Menu::getMenuTanpaResep() (class diagram 4.5.2.3) | Ada di class diagram fitur Data Menu | Dibuat di Sprint 2 | Membutuhkan data resep (SCP-004) | Dibuat di Sprint 2 |
| 7 | Tabel bawaan Laravel | Tidak ada di ERD | `sessions` (kolom `user_id`), `password_reset_tokens`, `cache`, `jobs` tetap ada | Dibutuhkan Laravel; nama kolom `user_id` ditetapkan handler session | Catatan, bukan deviasi ERD |
| 8 | Batas nilai (SRS Bab 6) | harga > 0, stok ≥ 0, jumlah ≥ 1, dst. | Tidak dibuat CHECK constraint; ditegakkan validasi server di controller, kolom uang unsigned | Validasi server sesuai SRS 6.2 | Catatan |
| 9 | ON DELETE `id_user` di tutup_kasir dan pengeluaran_operasional | Tidak disebut | RESTRICT | Konsisten dengan transaksi; user yang punya data tidak bisa terhapus | Catatan |
| 10 | Kolom waktu | Tidak ada di ERD | `created_at` dan `updated_at` di 9 tabel | Standar Eloquent, diizinkan PRD 3 | Catatan |
| 11 | SRS 3.3 Karakteristik Software | PHP 8.2 | PHP 8.3.30 | Versi yang disetujui di CLAUDE.md, kompatibel ke atas | Catatan |
| 12 | Halaman 403 (PRD 4.1 poin 6) | Hanya judul "Akses Ditolak" | Ditambah kalimat "Anda tidak memiliki hak akses ke halaman ini." dan tombol "Kembali ke Dashboard" | Pengguna perlu jalan kembali ke halaman yang boleh diakses | Penambahan teks, dibahas di Review Sprint |
| 13 | Label sidebar (DESIGN 3.1) | DESIGN: "Kelola Menu" | "Kelola Data Menu" | Mengikuti SRS 5.1.1 c dan use case 4.3.3 (SRS prioritas utama) | DESIGN disesuaikan |
| 14 | Ikon (DESIGN 5) | Daftar 10 ikon | Ditambah ikon `x` untuk tutup toast | Toast wajib bisa ditutup manual (DESIGN 4) | Catatan desain, DESIGN disesuaikan |
| 15 | Badge Hidden (DESIGN 4) | "abu" | Latar `hidden` 20% dengan teks `ink` | Kontras teks memenuhi WCAG AA | Catatan desain, DESIGN disesuaikan |
| 16 | Layout dan komponen UI | Tidak ada di class diagram | `layouts/app`, `layouts/guest`, 8 komponen Blade termasuk `sidebar-link` | Hanya pendukung tampilan; view class diagram dibuat di S1-04/S1-05 | Catatan |
| 17 | Pesan role kosong (SRS 6.2 a.1, PRD 6.1) | Hanya ada "Username dan password wajib diisi"; PRD memakainya juga untuk role | "Role wajib dipilih" | Supaya pengguna tidak bingung (keputusan Ridho) | Penambahan pesan; PRD 6.1 disesuaikan |
| 18 | Middleware CekRole | Tidak ada di class diagram | `app/Http/Middleware/CekRole` (alias `role`) | Mekanisme Laravel untuk 5.1.3 b | Catatan |
| 19 | Detail blokir login (lanjutan No 4) | Sequence 4.6.1: `setBlokir(5 menit)` di User | RateLimiter dua kunci: `login-gagal:{username}` (hitungan berturut-turut) dan `login-blokir:{username}` (300 detik sejak kegagalan ke-3) | RateLimiter bawaan menghitung durasi dari kegagalan pertama | Catatan teknis |
| 20 | `validasiKredensial(username, password)` | Role tidak termasuk parameter | Role dicek di `login()` lewat `getRole()` | Mengikuti signature class diagram dan urutan sequence 4.6.1 | Catatan |
| 21 | Route dashboard | Tidak ada controller dashboard di class diagram | `Route::view` langsung ke view dashboard | Di Sprint 3 diambil alih `LaporanController::dashboard()` | Catatan |
| 22 | Admin membuka /kasir/dashboard | Tidak diatur | 403 | Tiap role punya dashboard sendiri; akses Admin ke POS diatur di Sprint 2 | Catatan |
| 23 | Label role (DESIGN 3.2) | "Admin-Pemilik" | "Admin/Pemilik" + label "Role" | SRS 4.1 a, use case 4.3.1; aksesibilitas | DESIGN disesuaikan |
| 24 | Ikon (DESIGN 5) | — | + `eye`, `eye-off` | Tombol tampil/sembunyi password (DESIGN 3.2) | DESIGN disesuaikan |
| 25 | Komponen `x-input` | — | Slot opsional `akhiran` | Tombol password berada di dalam kotak input | Catatan desain |
| 26 | Username huruf besar | Username huruf kecil (6.1 a.1) | Di MySQL `ADMIN` tetap cocok dengan `admin`; blokir tetap per username huruf kecil | Collation MySQL tidak membedakan huruf besar/kecil | Catatan, dibahas di Review Sprint |
| 27 | Gambar saat Tambah Menu (SRS 6.1 c.4, PRD 6.2) | SRS hanya mengatur format/ukuran; PRD: wajib saat tambah | Wajib saat tambah, pesan "Gambar wajib diunggah"; format/ukuran tetap "Format gambar harus JPG/PNG maksimal 2 MB" | Pesan lebih jelas (keputusan Ridho) | Penambahan pesan; PRD 6.2 disesuaikan |
| 28 | Batas atas harga | Tidak diatur | Maksimal 4.294.967.295, pesan "Harga harus berupa angka positif" | Batas kolom int unsigned, mencegah error database | Catatan; PRD 6.2 disesuaikan |
| 29 | `validasiInput(request): bool` | Class diagram: bool | Tetap bool; hasil validasi disimpan di atribut privat `$validator` | Supaya tipe kembalian sama dengan class diagram | Catatan (atribut tambahan) |
| 30 | Tipe kembalian `getAll(): array`, `getMenuAktif(): array` | array | Collection Eloquent, diurutkan menurut nama menu | Collection adalah bentuk "array objek" di Laravel | Catatan |
| 31 | Route menu | — | Resource route `/admin/menu` dengan parameter `{id}` (angka), tanpa route model binding | Signature `edit(id)`, `update(request, id)`, `destroy(id)` sama persis dengan class diagram | Catatan |
| 32 | Toast hasil hapus menu yang punya riwayat | — | Toast peringatan (kuning) | Hapus ditolak, tetapi status berhasil diubah | Catatan |
| 33 | Komponen x-button (DESIGN 4) | 4 varian | + `outline-primary`, `outline-danger`, ukuran `ikon` 40×40 | Tombol ikon Ubah/Hapus di tabel (DESIGN 3.4) | DESIGN disesuaikan |
| 34 | Status di form Tambah Menu | Tidak diatur | "Aktif" terpilih saat form dibuka | Sesuai default kolom status di ERD/PRD 3.3 | Catatan; DESIGN 3.5 disesuaikan |
| 35 | Istilah form | Use case 4.3.3: "Edit Menu" | Judul "Ubah Menu"; tombol aksi "Ubah" | Mengikuti PRD 4.2 dan istilah aksi di daftar | Catatan istilah |
| 36 | Temuan uji manual: tombol Hapus di Daftar Menu (SRS 5.1.1 b, sequence 4.6.3) | Klik Hapus menampilkan konfirmasi "Yakin ingin menghapus menu ini?" | Bug: modal tidak muncul di semua baris, karena tombol berada di luar elemen ber-`x-data` sehingga Alpine tidak memasang `x-on:click` | Ditemukan Ridho saat uji di browser. Test lama hanya mengecek teks HTML, bukan struktur scope Alpine | Diperbaiki dengan `x-data` pada pembungkus halaman `menu/index`. Ditambah test DOM yang memeriksa tombol ada di dalam `x-data`, `data-action` ke `menu.destroy`, event modal, dan form POST + `_token` + `_method=DELETE`. Audit seluruh view: tidak ada direktif Alpine lain di luar `x-data`. Bukan deviasi SRS |

### Daftar screenshot untuk laporan RPL
- [ ] Struktur folder project dan `.env` (tanpa password)
- [ ] Migration setiap tabel + Designer relasi di phpMyAdmin
- [ ] Struktur tabel users, kategori_menu, menu (phpMyAdmin)
- [ ] Isi tabel users, kategori_menu, menu setelah `db:seed` (password berbentuk hash)
- [ ] Layout app (sidebar + topbar) tampilan desktop dan tablet (diambil saat S1-04)
- [ ] Halaman login (normal, role kosong, salah password, terblokir)
- [ ] Dashboard Admin dan Dashboard Kasir
- [ ] Halaman 403 saat Kasir membuka Kelola Menu
- [ ] Daftar menu, form tambah, form ubah, validasi error, modal hapus, toast sukses, toast tolak hapus
- [ ] Form tambah: kosong, pratinjau gambar, dan error validasi; form ubah terisi data lama
- [ ] Toast "Menu berhasil ditambahkan / diupdate / dihapus"
- [ ] Toast Hidden (menu punya riwayat: tambahkan satu baris `transaksi` + `detail_transaksi` lewat phpMyAdmin, lalu hapus menu itu)
- [ ] Modal "Hapus Menu" muncul setelah tombol Hapus diklik (bukti perbaikan temuan No 36)
- [ ] Coding AuthController, middleware role, MenuController, model Menu
- [ ] Hasil `php artisan route:list` (route dan middleware)
- [ ] Hasil `php artisan test`
- [ ] Hasil `php artisan test --testdox`
- [ ] Uji manual sesuai `docs/PENGUJIAN.md` 3.6
- [ ] Pull Request di GitHub (diajukan Ridho, di-review dan merge Gagah)

---

## Sprint 2 (belum aktif)
SCP-004 Bahan Baku & Resep, lalu SCP-002 Transaksi Penjualan. Menunggu data bahan baku dan resep.

## Sprint 3 (belum aktif)
SCP-005 Laporan & Keuangan.

## Sprint 4 (belum aktif)
Pengujian menyeluruh white box dan black box, perbaikan.
