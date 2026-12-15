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
| S1-04 | Autentikasi: login dengan role, blokir 3x/5 menit, logout, middleware role, Dashboard Admin dan Kasir | 4.1 SCP-001 a–e, 4.3.1, 5.1.3 a–d, 6.1 a, 6.2 a | sprint1-auth | Belum | |
| S1-05 | Kelola Data Menu: daftar, tambah (upload gambar), ubah, hapus + cek riwayat transaksi, status Hidden | 4.1 SCP-003 a–e, 4.3.3, 5.1.3 e, 6.1 c, 6.2 c | sprint1-menu | Belum | |
| S1-06 | Pengujian: feature test autentikasi dan menu (white box) + daftar skenario black box | Pertemuan 14 | sprint1-testing | Belum | |

### Hasil test
| Tanggal | Perintah | Hasil |
|---|---|---|
| 2026-12-16 | `php artisan test` | S1-01: 2 test, 2 assertions, lulus |
| 2026-12-16 | `php artisan test` | S1-02: 7 test, 19 assertions, lulus |
| 2026-12-16 | `php artisan test` | S1-03: 21 test, 77 assertions, lulus |

### Skenario black box Sprint 1 (diisi saat S1-06)
| No | Skenario | Hasil yang diharapkan | Status |
|---|---|---|---|
| | | | |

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

### Daftar screenshot untuk laporan RPL
- [ ] Struktur folder project dan `.env` (tanpa password)
- [ ] Migration setiap tabel + Designer relasi di phpMyAdmin
- [ ] Struktur tabel users, kategori_menu, menu (phpMyAdmin)
- [ ] Isi tabel users, kategori_menu, menu setelah `db:seed` (password berbentuk hash)
- [ ] Layout app (sidebar + topbar) tampilan desktop dan tablet (diambil saat S1-04)
- [ ] Halaman login (normal, salah password, terblokir)
- [ ] Dashboard Admin dan Dashboard Kasir
- [ ] Halaman 403 saat Kasir membuka Kelola Menu
- [ ] Daftar menu, form tambah, form ubah, validasi error, modal hapus, toast sukses, toast tolak hapus
- [ ] Coding AuthController, middleware role, MenuController, model Menu
- [ ] Hasil `php artisan test`
- [ ] Pull Request di GitHub (diajukan Ridho, di-review dan merge Gagah)

---

## Sprint 2 (belum aktif)
SCP-004 Bahan Baku & Resep, lalu SCP-002 Transaksi Penjualan. Menunggu data bahan baku dan resep.

## Sprint 3 (belum aktif)
SCP-005 Laporan & Keuangan.

## Sprint 4 (belum aktif)
Pengujian menyeluruh white box dan black box, perbaikan.
