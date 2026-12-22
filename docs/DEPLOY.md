# Panduan Deploy Spera POS ke InfinityFree

Panduan ini untuk meng-online-kan Spera POS di hosting gratis InfinityFree
(`https://sperapos.freehosting.dev`). Hosting ini tidak punya terminal, jadi
`php artisan`, `composer`, `npm`, dan `storage:link` tidak bisa dijalankan di sana.
Semua disiapkan di laptop (Laragon), lalu diunggah lewat FTP (FileZilla).

---

## 1. Gambaran struktur di hosting

Semua file harus berada di dalam `htdocs`. Isi folder `public/` Laravel ditaruh di root
`htdocs`, sedangkan kode Laravel lainnya ditaruh di subfolder `app_spera` yang dikunci.

```
htdocs/
├─ index.php          ← pintu masuk aplikasi (path sudah diarahkan ke app_spera/)
├─ .htaccess          ← paksa https, blokir app_spera/ dan file .env, arahkan ke index.php
├─ favicon.ico, robots.txt
├─ build/             ← CSS & JS hasil npm run build
├─ uploads/menu/      ← gambar menu (pengganti storage:link)
└─ app_spera/         ← TIDAK bisa dibuka dari browser (403)
   ├─ .env  .htaccess  artisan  composer.json  composer.lock
   ├─ app/  bootstrap/  config/  database/  routes/  resources/views/
   ├─ storage/        ← log, sesi, cache view (harus bisa ditulis)
   └─ vendor/         ← paket PHP versi produksi (tanpa paket testing)
```

Mengapa aman:
- `htdocs/.htaccess` menolak semua alamat yang diawali `/app_spera` dan semua file yang
  namanya diawali titik (`.env`, `.htaccess`).
- `app_spera/.htaccess` berisi `Require all denied` sebagai lapisan kedua.
- `uploads/.htaccess` menolak file `.php` di folder gambar, jadi file berbahaya yang
  lolos tidak bisa dijalankan.

Bagaimana gambar tampil tanpa `storage:link`: di `.env` produksi ada
`FILESYSTEM_PUBLIC_ROOT=uploads`. Disk `public` Laravel lalu menyimpan file ke
`htdocs/uploads/menu/...` dan `Storage::url()` menghasilkan
`https://sperapos.freehosting.dev/uploads/menu/...`. Di laptop baris ini tidak ada,
jadi perilaku lokal tetap seperti biasa (`storage/app/public` + `/storage`).

---

## 2. Persiapan di laptop (build)

1. Pastikan `php artisan test` lulus.
2. Buka **Terminal Laragon** di folder project, lalu jalankan:
   ```
   powershell -ExecutionPolicy Bypass -File scripts\build-deploy.ps1
   ```
   Skrip ini:
   - menjalankan `npm run build`;
   - menyalin kode ke `deploy/htdocs/app_spera` (tanpa `tests`, `node_modules`, `.git`, `docs`, `.env` lokal);
   - menjalankan `composer install --no-dev --optimize-autoloader` **di dalam salinan** (project asli tidak berubah);
   - membuat `.env` produksi dengan `APP_KEY` baru (hanya saat pertama kali);
   - menampilkan jumlah file dan ukuran.
3. Hasilnya ada di `deploy/htdocs/`. Folder `deploy/` tidak masuk git.

> **Ekstensi zip PHP wajib aktif** (Laragon → menu → PHP → Extensions → zip, lalu restart
> Laragon; cek dengan `php -m`). Tanpa zip, `composer install` di skrip mengambil paket lewat
> git, sehingga `vendor/` membawa folder `.git` dan file test dan jumlah file membengkak.

> Jangan menjalankan `php artisan config:cache` atau `route:cache` untuk hosting.
> File cache itu menyimpan alamat `C:\laragon\...` yang tidak ada di hosting.

---

## 3. Mengisi .env produksi

Buka `deploy/htdocs/app_spera/.env` dengan editor, lalu isi bagian database
(lihat di panel InfinityFree → **MySQL Databases**):

```
DB_HOST=sql302.infinityfree.com
DB_PORT=3306
DB_DATABASE=if0_43708335_pos
DB_USERNAME=if0_43708335
DB_PASSWORD=(password akun hosting / vPanel)
```

Pastikan juga:
```
APP_ENV=production
APP_DEBUG=false          ← wajib false: kalau true, error menampilkan password database
APP_URL=https://sperapos.freehosting.dev
FILESYSTEM_PUBLIC_ROOT=uploads
```

`APP_KEY` sudah diisi skrip. **Jangan diubah lagi** setelah aplikasi online
(kalau berubah, semua pengguna akan ter-logout). File `.env` ini tidak boleh di-commit.

---

## 4. Database: export dari Laragon

1. Buka phpMyAdmin Laragon (`http://localhost/phpmyadmin`), pilih database `db_pos_rpl`.
2. Tab **Export** → pilih **Custom**.
3. Bagian **Tables**: centang semua tabel pada kolom *Structure*. Pada kolom *Data*,
   centang semua tabel **kecuali** tiga tabel ini (strukturnya saja):

   | Tabel | Dipakai untuk | Data ikut? |
   |---|---|---|
   | `sessions` | sesi login (SESSION_DRIVER=database) | Tidak |
   | `cache` | cache, termasuk blokir login setelah gagal berkali-kali | Tidak |
   | `cache_locks` | kunci cache | Tidak |
   | `jobs`, `job_batches`, `failed_jobs` | antrean (tidak dipakai aplikasi) | Ya (kosong) |
   | `migrations` | catatan migration yang sudah jalan | **Ya** (penting untuk update) |
   | tabel aplikasi (`users`, `kategori_menu`, `menu`, `bahan_baku`, `resep`, `transaksi`, `detail_transaksi`, `tutup_kasir`, `pengeluaran_operasional`) | data aplikasi | Ya |

4. Bagian **Object creation options**: jangan centang *Add CREATE DATABASE / USE statement*
   (nama database di hosting berbeda).
5. Format **SQL**, klik **Export**. Hasilnya file `db_pos_rpl.sql`.

## 5. Database: import di hosting

1. Panel InfinityFree → **MySQL Databases** → klik **Admin** (phpMyAdmin) pada
   database `if0_43708335_pos`.
2. Tab **Import** → pilih file `db_pos_rpl.sql` → **Import**.
3. Jika muncul error `Unknown collation: 'utf8mb4_0900_ai_ci'`: buka file `.sql` di
   editor, ganti semua `utf8mb4_0900_ai_ci` menjadi `utf8mb4_unicode_ci`, lalu import ulang.
4. Cek: semua tabel muncul, tabel `users` berisi akun admin dan kasir.

> Saran keamanan: akun dari seeder memakai password yang diketahui orang lain.
> Setelah online, ganti password admin dan kasir.

---

## 6. Upload file lewat FileZilla

### 6a. Bersihkan htdocs dari file bawaan InfinityFree

Akun baru berisi file contoh di `htdocs`, misalnya `index2.html` (halaman "Welcome"),
dan kadang `.htaccess` atau `index.html` bawaan. File ini harus dihapus agar tidak
menutupi `index.php` Spera POS.

1. Hubungkan FileZilla (Host, Username, Password, Port 21 ada di panel InfinityFree →
   **FTP Details**).
2. Di panel kanan (server), masuk ke folder `htdocs`.
3. Pilih **semua file bawaan** di dalam `htdocs` (misalnya `index2.html`, `index.html`,
   `.htaccess` lama) → klik kanan → **Delete**.
   Supaya file yang namanya diawali titik terlihat: menu **Server → Force showing hidden files**.
4. **Jangan** menghapus atau mengunggah apa pun di luar `htdocs`
   (file `DO NOT UPLOAD FILES HERE` dibiarkan).

### 6b. Upload

1. Di panel kiri (laptop), buka `deploy/htdocs/`.
2. Pilih **semua isinya** (bukan folder `htdocs`-nya) → seret ke `htdocs` di server.
   Urutan yang disarankan agar mudah diulang jika terputus:
   1. `app_spera/vendor` (paling banyak file, paling lama)
   2. sisa `app_spera/` (termasuk `.env` dan `.htaccess`)
   3. `build/`, `uploads/`, `index.php`, `.htaccess`, `favicon.ico`, `robots.txt`
3. Jika ada file gagal (tab **Failed transfers** di bawah), klik kanan →
   **Reset and requeue all** → jalankan antrean lagi.
4. Kalau FileZilla menanyakan file yang sudah ada, pilih **Overwrite if source newer**.

Tips: jika koneksi sering putus, kurangi jumlah koneksi di
**Site Manager → Transfer Settings → Limit number of simultaneous connections = 2**.

---

## 7. Cek setelah upload

| Buka di browser | Hasil yang benar |
|---|---|
| `https://sperapos.freehosting.dev` | halaman login Spera POS dengan tampilan lengkap |
| `http://sperapos.freehosting.dev` | otomatis pindah ke `https://` |
| `https://sperapos.freehosting.dev/app_spera/.env` | 403 Forbidden |
| `https://sperapos.freehosting.dev/app_spera/vendor/autoload.php` | 403 Forbidden |
| `https://sperapos.freehosting.dev/app_spera/storage/logs/laravel.log` | 403 Forbidden |
| `https://sperapos.freehosting.dev/uploads/` | 403 Forbidden (tidak menampilkan daftar file) |

Lalu uji fitur: login admin, tambah menu dengan gambar (gambar harus tampil di daftar
menu dan di halaman transaksi), kelola bahan baku dan resep, login kasir, buat transaksi
sampai struk.

Cek ekstensi PHP (hanya jika upload gambar atau halaman error): buat file `htdocs/cek.php`
berisi `<?php phpinfo();`, buka di browser, pastikan `pdo_mysql`, `mbstring`, `openssl`,
dan `fileinfo` aktif. **Hapus `cek.php` segera setelah dicek.**

---

## 8. Update aplikasi (misalnya setelah Sprint 3)

1. Selesaikan dan merge Sprint 3 seperti biasa, `php artisan test` lulus.
2. Jalankan lagi `scripts\build-deploy.ps1`. `.env` produksi yang lama dipakai ulang
   otomatis, jadi `APP_KEY` tidak berubah.
3. Upload hanya yang berubah ke `htdocs`:

   | Yang berubah | Upload |
   |---|---|
   | controller, model, middleware | `app_spera/app/` |
   | route | `app_spera/routes/` |
   | tampilan Blade | `app_spera/resources/views/` |
   | config | `app_spera/config/` |
   | CSS/JS (hampir selalu) | **hapus dulu** `htdocs/build/` di server, lalu upload `build/` baru |
   | paket composer baru (Sprint 3: `barryvdh/laravel-dompdf`) | `app_spera/vendor/` **dan** `app_spera/bootstrap/cache/packages.php` + `services.php` |

   **Jangan** menimpa `app_spera/.env` dan `htdocs/uploads/` (berisi gambar yang
   diunggah di hosting).
4. Jika ada migration baru (perubahan tabel):
   1. Di laptop: `php artisan migrate --pretend` → salin SQL yang ditampilkan.
   2. Di phpMyAdmin hosting: tab **SQL** → tempel → **Go**.
   3. Lihat angka `batch` terbesar di tabel `migrations`, lalu tambahkan catatan
      migration-nya dengan angka itu + 1 (contoh: batch terbesar 1 → isi 2):
      ```sql
      INSERT INTO migrations (migration, batch)
      VALUES ('2026_12_20_000001_contoh_nama_migration', 2);
      ```
   Tabel Sprint 3 (`tutup_kasir`, `pengeluaran_operasional`) sudah ada sejak Sprint 1,
   jadi langkah ini hanya perlu jika ada migration baru.
5. **Sprint 3 (tutup kasir):** anomali selisih > 10% dicatat ke `storage/logs/laravel.log`
   dengan level *warning*. Template `.env` produksi sudah diubah menjadi `LOG_LEVEL=warning`,
   tetapi `.env` lama dipakai ulang skrip build, jadi ubah juga secara manual:
   - di laptop: `deploy/htdocs/app_spera/.env` baris `LOG_LEVEL=error` → `LOG_LEVEL=warning`;
   - di hosting: unduh `app_spera/.env` lewat FileZilla, ubah baris yang sama, unggah lagi
     (hanya baris itu; `APP_KEY` jangan diubah).
6. **Sprint 3 (ekspor PDF, S3-03):** paket `barryvdh/laravel-dompdf` menambah ±322 file di
   `vendor/` (lokal 8.960 → 9.282). Unggah ulang `app_spera/vendor/` **dan**
   `app_spera/bootstrap/cache/packages.php` + `services.php`. Folder `storage/fonts` **tidak
   perlu** dibuat: PDF memakai font bawaan Helvetica dan dompdf hanya menulis cache font jika
   foldernya sudah ada.
   **Paket hasil composer audit sudah diperbarui (S3-05, 2026-12-22):** 9 paket naik versi
   minor/patch (guzzlehttp/guzzle 8.8.1, guzzlehttp/psr7 3.7.0, league/commonmark 2.11.1,
   symfony/error-handler, http-foundation, http-kernel, mailer, mime, routing v7.4.27);
   `composer audit` bersih; versi cocok untuk PHP 8.3 (lokal) dan 8.4 (hosting). Setelah
   `scripts\build-deploy.ps1`, unggah ulang:
   - `app_spera/vendor/` (minimal folder `guzzlehttp/guzzle`, `guzzlehttp/psr7`,
     `league/commonmark`, `symfony/error-handler`, `symfony/http-foundation`, `symfony/http-kernel`,
     `symfony/mailer`, `symfony/mime`, `symfony/routing`, dan `vendor/composer/`; lebih aman
     seluruh `vendor/`);
   - `app_spera/bootstrap/cache/packages.php` + `services.php` dan `app_spera/composer.lock`;
   - `app_spera/app/Http/Controllers/TutupKasirController.php` (perbaikan Temuan T1, S3-06).
   Tidak ada migration.
7. Hapus isi `app_spera/storage/framework/views/` di server (jangan hapus foldernya)
   supaya tampilan lama tidak tersimpan di cache.
8. Ulangi pengecekan di bagian 7. Tambahan Sprint 3: buka Laporan Laba Rugi, klik
   **Ekspor PDF**, dan pastikan PDF terunduh dalam waktu ≤ 3 detik (SRS 5.1.2.1 d).

---

## 9. Jika ada masalah

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| Error 500 / halaman putih | `.env` salah atau belum terunggah, folder `vendor` belum lengkap | Cek `.env` ada di `app_spera/`; upload ulang `vendor/`; lihat `app_spera/storage/logs/laravel.log` (unduh lewat FileZilla) |
| "Class ... not found" (Pail, Collision) | `bootstrap/cache/packages.php` dari laptop (versi dev) terunggah | Upload `packages.php` dan `services.php` dari `deploy/htdocs/app_spera/bootstrap/cache/` |
| Tampilan tanpa warna/CSS | folder `build/` belum terunggah, atau `APP_URL` salah | Upload `build/`; pastikan `APP_URL=https://sperapos.freehosting.dev` dan `APP_ENV=production` |
| "SQLSTATE ... Access denied / Connection refused" | `DB_*` salah | Samakan dengan panel InfinityFree; `DB_HOST` bukan `127.0.0.1` |
| Error 419 "Page Expired" saat login | sesi/cookie | Pastikan tabel `sessions` ada dan buka situs lewat `https://` |
| Gambar menu tidak tampil | `FILESYSTEM_PUBLIC_ROOT` tidak diisi, atau folder `uploads/menu` tidak ada | Isi `FILESYSTEM_PUBLIC_ROOT=uploads`; buat folder `htdocs/uploads/menu` |
| Halaman "Welcome" InfinityFree masih muncul | file bawaan belum dihapus | Hapus `index2.html` / `index.html` di `htdocs` (bagian 6a) |
