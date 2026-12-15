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
| S1-02 | Implementasi database: migration 9 tabel sesuai ERD, model + relasi, seeder akun, kategori, menu, `storage:link` | 4.5.1 ERD, 6.1 | sprint1-database | Belum | |
| S1-03 | Layout dan komponen UI: layout app (sidebar + topbar), komponen button, card, badge, input, toast, modal, halaman 403 | 3.1, 5.1.1 | sprint1-layout | Belum | |
| S1-04 | Autentikasi: login dengan role, blokir 3x/5 menit, logout, middleware role, Dashboard Admin dan Kasir | 4.1 SCP-001 a–e, 4.3.1, 5.1.3 a–d, 6.1 a, 6.2 a | sprint1-auth | Belum | |
| S1-05 | Kelola Data Menu: daftar, tambah (upload gambar), ubah, hapus + cek riwayat transaksi, status Hidden | 4.1 SCP-003 a–e, 4.3.3, 5.1.3 e, 6.1 c, 6.2 c | sprint1-menu | Belum | |
| S1-06 | Pengujian: feature test autentikasi dan menu (white box) + daftar skenario black box | Pertemuan 14 | sprint1-testing | Belum | |

### Hasil test
| Tanggal | Perintah | Hasil |
|---|---|---|
| 2026-12-16 | `php artisan test` | S1-01: 2 test, 2 assertions, lulus |

### Skenario black box Sprint 1 (diisi saat S1-06)
| No | Skenario | Hasil yang diharapkan | Status |
|---|---|---|---|
| | | | |

### Catatan deviasi (beda dengan SRS / class diagram / ERD)
Setiap perbedaan dicatat di sini, karena akan dibahas di Review Sprint.

| No | Bagian | Di SRS | Di coding | Alasan | Tindakan (SRS disesuaikan / coding diperbaiki) |
|---|---|---|---|---|---|
| 1 | Konfigurasi (S1-01) | Tidak diatur | Zona waktu `Asia/Jakarta` di `config/app.php`; font Plus Jakarta Sans dimuat lokal dari npm (`@fontsource-variable/plus-jakarta-sans`), bukan CDN | Catatan konfigurasi, bukan deviasi SRS. Waktu transaksi/laporan harus WIB; font lokal tidak bergantung server luar | Tidak perlu tindakan |

### Daftar screenshot untuk laporan RPL
- [ ] Struktur folder project dan `.env` (tanpa password)
- [ ] Migration setiap tabel + Designer relasi di phpMyAdmin
- [ ] Struktur tabel users, kategori_menu, menu (phpMyAdmin)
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
