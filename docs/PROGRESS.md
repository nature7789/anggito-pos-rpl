# PROGRESS — Spera POS

Dokumen pelacakan pengerjaan. Diperbarui setelah setiap tugas selesai dan disetujui Ridho.
Isi dokumen ini menjadi bahan laporan RPL: Sprint Planning, Implementasi Sprint, dan Review Sprint.

**Sprint aktif: SPRINT 3 — Mengelola Laporan & Keuangan (SCP-005)**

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
| 37 | FormBahanBakuView (class diagram 4.5.2.4) | View form terpisah | (S2-01) Form tambah/ubah berupa modal di halaman daftar bahan baku; BahanBakuController tanpa `create()`/`edit()` | Class diagram BahanBakuController memang hanya punya index, store, update, destroy; form pendek cukup sebagai modal (keputusan Ridho) | Catatan |
| 38 | Pesan validasi bahan baku (SRS 6.2 d) | Hanya "Stok harus berupa angka positif" | + "Nama bahan wajib diisi", "Nama bahan sudah digunakan", "Nama bahan maksimal 50 karakter", "Satuan wajib dipilih", "Harga beli harus berupa angka positif" | Setiap input butuh pesan yang jelas (keputusan Ridho) | Penambahan pesan; PRD 6.3 disesuaikan |
| 39 | Cek hapus bahan baku (use case 4.3.4) | Ditolak jika bahan dipakai resep menu | Memeriksa resep semua menu, Aktif maupun Hidden | Menu Hidden masih bisa diaktifkan lagi dan resepnya tetap dibutuhkan | Catatan |
| 40 | Pesan hapus bahan ditolak | Ada dua versi kalimat (use case dan notifikasi sequence) | Versi use case: "Bahan baku tidak dapat dihapus karena masih digunakan pada resep [nama menu]. Hapus resep terlebih dahulu.", nama menu urut abjad dan digabung koma, tampil sebagai toast kuning (warning) | Keputusan Ridho; penghapusan ditolak, bukan error sistem | Catatan |
| 41 | Teks konfirmasi hapus | Tidak diatur untuk bahan baku dan resep | "Yakin ingin menghapus bahan baku ini?" dan "Yakin ingin menghapus resep menu ini?" (judul modal "Hapus Bahan Baku" / "Hapus Resep") | Mengikuti pola konfirmasi menu (SRS 5.1.1 b) | Catatan |
| 42 | Parameter ResepController (class diagram 4.5.2.4) | `create(idMenu)`, `update(request, id)`, `destroy(id)` | `{id}` pada update/destroy = `id_menu`; `create(idMenu)` dipakai untuk form buat dan form ubah; `store()` diteruskan ke `update()` jika menu ternyata sudah punya resep | Satu resep = seluruh baris milik satu menu, sehingga ubah/hapus dilakukan per menu; mencegah baris ganda jika form dikirim dua kali | Catatan |
| 43 | Validasi resep | `- validasiTakaran(takaran): bool` | Tetap ada, dipanggil di dalam helper privat tambahan `validasiInputResep(request): bool` yang juga memeriksa bahan baku dan jumlah baris | Satu form berisi banyak baris bahan | Catatan (function tambahan) |
| 44 | Pesan resep (SRS 6.2 d) | "Resep berhasil disimpan", "Takaran harus berupa angka positif", "Bahan baku tidak ditemukan" | + "Bahan baku sudah ada di resep menu ini", "Resep minimal berisi satu bahan baku", "Resep berhasil diupdate", "Resep berhasil dihapus" | Kasus yang muncul dari form banyak baris dan aksi ubah/hapus (keputusan Ridho) | Penambahan pesan; PRD 6.3 disesuaikan |
| 45 | MappingResepView | `tampilkanMenuTanpaResep()`, `tampilkanFormResep()` | Halaman dua bagian: "Menu Belum Memiliki Resep" (tombol Buat Resep) dan "Resep Tersimpan" (Ubah/Hapus); menu Hidden ikut tampil dengan badge status | Admin perlu melihat dan mengubah resep yang sudah ada (keputusan Ridho) | Catatan |
| 46 | Tipe data SCP-004 (lanjutan No 2 dan No 30) | array / float | `getAll()`, `getByMenu()`, `getByBahan()`, `getMenuTanpaResep()` mengembalikan Collection; stok, stok_minimum, jumlah_bahan `decimal(10,2)`; harga_beli `int unsigned` | Sama dengan alasan No 2 dan No 30 | Catatan |
| 47 | Data awal bahan baku dan resep | Tidak diatur | Data asli pemilik: 12 bahan dan 38 baris resep untuk 8 menu (stok Matcha Bubuk dan Bubuk Red Velvet masih perkiraan); air tidak dicatat; susu magic diuraikan menjadi UHT, Creamer, SKM; Bomberry pindah ke kategori Kopi | Data nyata untuk validasi stok (S2-02) dan HPP (Sprint 3); rincian di PRD 3.11 | PRD 3.11 disesuaikan |
| 48 | Navigasi SCP-004 (SRS 5.1.1 d) | Menu Kelola Data Bahan Baku & Resep | Satu item sidebar "Kelola Data Bahan Baku & Resep" (ikon `package`), tombol "Mapping Resep" (ikon `book-open`) di halaman bahan baku, dan kartu tautan cepat di dashboard Admin | Dua halaman berada dalam satu fitur (keputusan Ridho) | DESIGN disesuaikan |
| 49 | Sequence 4.6.4 | Alt "Tambah / edit bahan baku" memanggil `store(request)`; alur resep hanya simpan resep (`store`) dengan `validasiTakaran(takaran)` langsung; ubah dan hapus resep tidak digambarkan | Ubah bahan baku memakai `update(request, id)`; ubah dan hapus resep memakai `update(request, id)` dan `destroy(id)`; `validasiTakaran()` dipanggil lewat `validasiInputResep()` (No 43). Langkah lain (index → getAll, simpan → cekStokMinimum → isStokMenipis → peringatan menipis, index → getMenuTanpaResep, create(idMenu), destroy → cekPenggunaanDiResep → getByBahan → hapus) sesuai diagram | `update` dan `destroy` ResepController ada di class diagram 4.5.2.4 dan SCP-004 meminta ubah/hapus resep | Sequence 4.6.4 dilengkapi saat revisi SRS |
| 50 | Ubah satuan bahan baku | Tidak diatur | Satuan boleh diubah walaupun bahan sudah dipakai di resep; tidak ada aturan tambahan | Keputusan Ridho; admin bertanggung jawab menyesuaikan takaran | Catatan |
| 51 | Peringatan stok menipis (use case 4.3.4) | Peringatan saat stok ≤ stok minimum | Toast kuning "Stok [Nama Bahan] menipis, segera belanja!" hanya setelah simpan; di daftar ditandai baris kuning dan badge "Menipis" | Toast tidak muncul berulang setiap halaman dibuka, tetapi status tetap terlihat di daftar | Catatan |
| 52 | Keranjang (S2-02, use case 4.3.2) | Keranjang belanja + catatan | Disimpan di session; satu baris per menu + catatan, kunci `{id_menu}-{8 karakter hash catatan}`. Catatan dibandingkan setelah spasi awal/akhir dibuang dan tanpa beda huruf besar/kecil; teks yang tampil adalah yang pertama diketik; teks catatan tidak ikut di URL | Catatan berbeda harus menjadi baris detail_transaksi terpisah (keputusan Ridho) | Catatan |
| 53 | Jumlah dan catatan (SRS 6.1 b.2–3) | Jumlah bulat minimal 1; catatan maks 100 karakter; tanpa teks pesan | Batas 99 per baris keranjang (= per baris detail_transaksi); pesan "Jumlah minimal 1", "Jumlah maksimal 99", "Catatan maksimal 100 karakter"; tombol − / + di baris keranjang (`ubahJumlah`) | Mencegah salah ketik jumlah besar; setiap input butuh pesan (keputusan Ridho) | Penambahan pesan; PRD 6.4 disesuaikan |
| 54 | Label "Habis" (SRS 6.1 b.1, 6.2 b.1) | Menu habis jika stok tidak mencukupi | Habis = 1 porsi lagi tidak bisa dibuat dari stok setelah isi keranjang, dihitung dari total semua baris menu yang sama + bahan yang dipakai menu lain di keranjang. Menu tanpa resep dianggap Habis, pesan tambahan "Menu [Nama Menu] belum memiliki resep" | Stok bahan dipakai bersama beberapa menu | Penambahan pesan; PRD 6.4 disesuaikan |
| 55 | Function TransaksiController (class diagram 4.5.2.2) | `hapusDariKeranjang(idMenu)`; tidak ada function ubah jumlah | `hapusDariKeranjang(kunci)`; function tambahan `ubahJumlah(request, kunci)`, `ambilKeranjang()`, `totalJumlahMenu(idMenu)`, privat `buatKunci()`, `buangMenuTidakTersedia()`, `pesanStokGagal()` | Satu menu bisa punya beberapa baris (catatan berbeda), jadi baris dikenali dari kunci | Catatan (function tambahan) |
| 56 | ValidasiStokController | «controller» dengan validasiStok, kurangiStok, hitungKebutuhanBahan, cekKetersediaan | Tanpa route, dipanggil TransaksiController. Perhitungan dalam satuan seperseratus (bilangan bulat). Tambahan `getBahanKurang()` (nama bahan untuk pesan) dan `BahanBaku::keSeperseratus()` | Menghindari selisih pembulatan float (8,08 × 3) | Catatan (function tambahan) |
| 57 | Menu Hidden/terhapus di keranjang | Tidak diatur | Dibuang otomatis dari keranjang saat POS dibuka, toast kuning "Menu [Nama Menu] tidak tersedia" | SRS 6.1 b.1: hanya menu Aktif yang dapat dipilih | Penambahan pesan |
| 58 | Hapus item keranjang (SCP-002) | Hapus item | Tombol Hapus dan tombol − saat jumlah 1 membuka modal "Hapus dari Keranjang" / "Hapus [Nama Menu] dari keranjang?"; komponen `x-modal` menerima pesan lewat event dan menampilkannya dengan `x-text` | Tombol Hapus selalu didahului konfirmasi (SRS 5.1.1 b); `x-text` mencegah HTML dari nama menu | DESIGN 4 disesuaikan |
| 59 | Akses POS dan navigasi (lanjutan No 22) | Kasir dan Admin/Pemilik (use case 4.3.2) | Route `role:kasir,admin`; item sidebar "Transaksi Penjualan" (ikon `shopping-cart`) untuk kedua role; kartu tautan cepat di Dashboard Kasir dan Admin; ikon `minus` | Sesuai aktor use case 4.3.2 | DESIGN 3.1 dan 5 disesuaikan |
| 60 | Uang diterima dan kembalian (PRD 8 No 2) | ERD transaksi tanpa kolom uang diterima/kembalian | Tidak disimpan di database; disimpan di session `struk_terakhir` untuk struk terakhir | ERD tetap sesuai SRS (keputusan Ridho) | PRD 8 No 2 terjawab |
| 61 | `prosesTunai(nominal)` (class diagram 4.5.2.2) | Parameter nominal | `prosesTunai(Request)`, nominal dibaca dari field form `nominal` | Pola Laravel, sama dengan `store(request)` | Catatan |
| 62 | `simpanTransaksi(): Transaksi` | Tanpa parameter | Tetap tanpa parameter; metode pembayaran dibaca dari session `metode_pembayaran` yang diisi `prosesTunai()` / `prosesQRIS()` | Mengikuti signature class diagram | Catatan |
| 63 | Sequence 4.6.2 langkah 22–24 | `prosesTunai` → `hitungKembalian` → `tampilkanKembalian()`, simpan di langkah 30 | `tampilkanKembalian()` dan `tampilkanPeringatanKembalian()` berupa pratinjau Alpine sebelum tombol "Proses Pembayaran"; server menghitung ulang kembalian lalu menyimpan dalam satu request | Use case 4.3.2 langkah 6: tombol "Proses Pembayaran" langsung menyimpan; nilai resmi tetap dari server | Sequence 4.6.2 disesuaikan saat revisi SRS |
| 64 | Sequence 4.6.2 langkah 30–34 | simpan → detail → kurangiStok | Di dalam satu DB transaction: `lockForUpdate` baris bahan baku → validasi ulang stok → `Transaksi::simpan()` → `DetailTransaksi::simpan()` per baris keranjang → `kurangiStok(idTransaksi)`; gagal → rollback, keranjang tetap | SRS 6.2 b.5: stok tidak boleh minus, juga saat dua kasir menyimpan bersamaan | Sequence 4.6.2 dilengkapi saat revisi SRS |
| 65 | `tampilkanStruk(transaksi)` (PembayaranView) | Function view | Halaman `transaksi/struk` lewat method tambahan `struk(id)` (`GET /transaksi/{id}/struk`), bisa dibuka Kasir dan Admin. Uang diterima dan kembalian hanya tampil untuk struk Tunai terakhir (session); struk lama tanpa baris itu | Struk punya alamat sendiri (bisa di-refresh); data uang tidak ada di DB (No 60) | Catatan (method tambahan) |
| 66 | Helper privat TransaksiController | — | `validasiKeranjang()`, `tolakPembayaran(pesan)`, `rupiah(nilai)` | Pemeriksaan sama dipakai prosesTunai, prosesQRIS, dan simpanTransaksi | Catatan (function tambahan) |
| 67 | Pesan pembayaran (SRS 6.2 b.2–4) | Hanya "Uang kurang Rp [X]" | + "Keranjang masih kosong", "Metode pembayaran wajib dipilih", "Nominal uang harus berupa angka" (bilangan bulat 0–4.294.967.295), "Transaksi berhasil disimpan" | Setiap validasi butuh pesan yang jelas (keputusan Ridho) | Penambahan pesan; PRD 6.4 disesuaikan |
| 68 | Tanda QRIS menunggu konfirmasi | Tidak diatur | Session `metode_pembayaran = QRIS` dihapus saat keranjang berubah, saat Batal, dan saat pembayaran gagal; `konfirmasiQRIS()` tanpa tanda ditolak "Metode pembayaran wajib dipilih" | Yang disimpan harus sama dengan keranjang yang tampil saat QRIS dipilih | Catatan |
| 69 | Tipe float (lanjutan No 2) | `hitungTotal(): float`, `hitungKembalian(nominal): float`, `total`, `harga`, `subtotal` float | `int` (rupiah bilangan bulat) | SRS 6.1 b.5 | Catatan |
| 70 | "Uang kembalian tidak tersedia" (use case 4.3.2 langkah 5) | Peringatan + opsi pembayaran alternatif | Tombol "Uang kembalian tidak tersedia" hanya muncul jika ada kembalian; menampilkan peringatan + tombol "Beralih ke QRIS"; tidak disimpan | Keputusan Ridho | Catatan |
| 71 | Isi struk (SCP-002 j) | Struk digital di layar | "Spera Coffee", "Tambak Boyo, Condong Catur", "#" + id, tanggal-jam, nama kasir, item (jumlah × harga, catatan, subtotal), total, metode; Tunai terakhir + uang diterima dan kembalian; tanpa tombol cetak; tombol "Transaksi Baru". Tidak ada peringatan stok menipis setelah transaksi | SRS 2.5 e: struk digital; peringatan menipis milik SCP-004 | Catatan |
| 72 | Ikon (DESIGN 5) | — | + `banknote` (Tunai), `qr-code` (QRIS) | Pilihan metode di modal Pembayaran | DESIGN disesuaikan |
| 73 | Total kas tutup kasir (SCP-005 a) | Total uang tunai yang seharusnya ada di laci | (S3-01) `Transaksi::getTotalTunai(tanggal)` = jumlah `total` transaksi Tunai pada tanggal itu; tanpa modal awal laci; QRIS tidak dihitung | SRS tidak menyebut modal awal | Catatan |
| 74 | Tutup kasir dua kali (keputusan C1 a) | Tidak diatur | Satu tutup kasir per tanggal (dicek di controller, tanpa unique index); simpan kedua ditolak dengan toast kuning "Tutup kasir hari ini sudah dilakukan"; halaman menampilkan data tersimpan tanpa form. Transaksi Tunai setelah tutup kasir di hari yang sama tidak ikut terhitung | SRS: "tutup kasir harian"; `getByTanggal(tanggal)` mengembalikan satu data | Penambahan pesan; catatan |
| 75 | Pencatatan anomali (SRS 5.1.3 f, keputusan C2 a) | "Sistem catat sebagai anomali untuk audit" | ERD tidak punya kolom anomali, jadi tidak diubah. `catatAnomali()` menulis `Log::warning` "Anomali tutup kasir: selisih lebih dari 10%" (tanggal, id_user, total_kas, uang_fisik, selisih, keterangan) ke `storage/logs/laravel.log`, hanya setelah keterangan lolos validasi. `LOG_LEVEL=warning` di `deploy-template/.env.production.example`; `.env` hosting diubah manual (DEPLOY.md 8) | Jejak audit tanpa mengubah ERD | Catatan |
| 76 | Batas 10% (SRS 6.1 e.2, keputusan C3 a) | "Selisih lebih dari 10% dari total kas" | `abs(selisih) × 10 > total_kas` (bilangan bulat, tanpa pembagian). Tepat 10% bukan anomali; total kas 0 dengan selisih ≠ 0 termasuk anomali | Menghindari pembagian nol dan pembulatan float | Catatan |
| 77 | Pesan tutup kasir (SRS 6.2 e.1–2) | Tanpa teks pesan | "Uang fisik wajib diisi", "Uang fisik harus berupa angka" (bilangan bulat 0–4.294.967.295), "Keterangan wajib diisi karena selisih lebih dari 10%", "Keterangan maksimal 16.000 karakter" | Setiap validasi butuh pesan; batas 16.000 karakter (× 4 byte utf8mb4 < 65.535 byte kolom `text`) mencegah error database (keputusan Ridho) | Penambahan pesan; PRD 6.5 disesuaikan |
| 78 | Sequence 4.6.5 | `hitungSelisih(uangFisik)` → `tampilkanSelisih()` dipanggil sebelum Simpan | `tampilkanSelisih()` dan `tampilkanPeringatanAnomali()` berupa pratinjau Alpine saat uang fisik diketik; server menghitung ulang `hitungSelisih()` dan `cekSelisihBesar()` di `simpan(request)`; total_kas, selisih, dan tanggal dari form diabaikan | Pola sama dengan No 63; nilai resmi tetap dari server | Sequence 4.6.5 disesuaikan saat revisi SRS |
| 79 | Route dan atribut TutupKasirController | Tidak diatur | `GET /admin/tutup-kasir` → `index()`, `POST /admin/tutup-kasir` → `simpan(request)` (role admin). `hitungTotalTunaiIdeal()` dan `hitungSelisih()` public tanpa route. Atribut privat tambahan `$totalKas` dan `$tutupKasir`, karena `cekSelisihBesar(selisih)` dan `catatAnomali()` tidak punya parameter total kas/data | Signature sama dengan class diagram 4.5.2.5 | Catatan (atribut tambahan) |
| 80 | Tampilan tutup kasir | — | Item sidebar Admin "Tutup Kasir" (ikon `wallet`); textarea Keterangan memakai gaya `x-input`; selisih ditampilkan "Lebih Rp X" / "Kurang Rp X" / "Pas, tidak ada selisih" (Over/Short di use case 4.3.5) | SRS 5.1.1 c memakai istilah "Tutup Kasir" | DESIGN 3.1, 3.9, dan 5 disesuaikan |
| 81 | `TutupKasir::isAnomali(): bool` | Tidak ada di class diagram 4.5.2.5 | Function tambahan di model, rumus sama dengan No 76, dipakai untuk badge "Anomali" dan kotak merah pada data tersimpan | Status anomali dihitung dari data tersimpan (No 75); `cekSelisihBesar()` privat di controller (keputusan Ridho) | Catatan (function tambahan) |
| 82 | Nama input nominal (S3-02) | Atribut view `inputNominal`; use case 4.3.5: "Nominal" | Input form bernama `jumlah` (kolom ERD `pengeluaran_operasional.jumlah`) dengan label "Nominal"; atribut `inputNominal` = kolom `jumlah` | Nama kolom ERD tetap; istilah tampilan mengikuti use case | Catatan |
| 83 | Pesan pengeluaran (SRS 6.2 e.3) | Hanya "Nominal harus berupa angka positif" | + "Kategori wajib dipilih", "Tanggal wajib diisi" (juga untuk format salah dan tanggal yang tidak ada, mis. 31/02), "Tanggal tidak boleh melebihi hari ini" (hari ini menurut WIB), "Keterangan maksimal 255 karakter" | Setiap validasi butuh pesan yang jelas (keputusan Ridho) | Penambahan pesan; PRD 6.6 disesuaikan |
| 84 | `getByPeriode(periode)` dan `getTotal(periode)` (class diagram 4.5.2.5) | Ada di model PengeluaranOperasional | Belum dibuat di S3-02; dibuat di S3-03 | Bentuk "periode" (harian/mingguan/bulanan) ditentukan bersama laporan laba rugi (keputusan Ridho) | Dibuat di S3-03 |
| 85 | Koreksi salah input pengeluaran | Class diagram tidak punya ubah/hapus; SRS hanya menyebut form | Tidak ada fitur koreksi (ubah/hapus) dan tidak ada daftar pengeluaran di halaman form; salah input diperbaiki pemilik langsung lewat phpMyAdmin (tabel `pengeluaran_operasional`). Pencegahan: kategori tanpa pilihan bawaan, tanggal otomatis hari ini dan tidak bisa melebihi hari ini, nominal dengan prefix "Rp" | Sesuai class diagram (pilihan 1 a dan 2 a, keputusan Ridho); data tetap terlihat di laporan S3-03 | Keterbatasan; diusulkan masuk revisi SRS |
| 86 | Route dan tambahan PengeluaranController / PengeluaranOperasional | — | `GET /admin/pengeluaran/create` → `create()`, `POST /admin/pengeluaran` → `store(request)` (role admin), tanpa index/edit/update/destroy; atribut privat `$validator` (pola No 29); konstanta `PengeluaranOperasional::KATEGORI` dipakai validasi dan dropdown; relasi `user()` dan `User::pengeluaranOperasional()`; `id_user` dari pengguna login; tanggal tanpa batas bawah (pengeluaran hari sebelumnya boleh dicatat) | Satu sumber daftar kategori sesuai SRS 6.1 e.3 dan enum ERD (keputusan Ridho) | Catatan |
| 87 | Tampilan pengeluaran | — | Item sidebar Admin "Pengeluaran Operasional" (ikon `receipt`, di bawah Tutup Kasir); setelah simpan form kembali kosong dengan tanggal hari ini; isian lama tetap setelah validasi gagal | Nama menu sesuai use case 4.3.5 | DESIGN 3.1, 3.10, dan 5 disesuaikan |
| 88 | Parameter periode (S3-03, class diagram 4.5.2.5) | `getByPeriode(periode)`, `getTotal(periode)`, `hitungHPP(periode)`, `labaRugi(periode)`, `eksporPDF(periode)` | Model dan `hitung*` menerima `CarbonPeriod` (tanggal awal–akhir). `labaRugi`/`eksporPDF` menerima teks harian/mingguan/bulanan dari URL (`/admin/laporan/laba-rugi/{periode}`) + `?tanggal=Y-m-d`, diubah oleh helper `buatPeriode()` | Satu parameter berisi rentang tanggal | Catatan |
| 89 | Periode laporan (SCP-005 e) | Harian/mingguan/bulanan | Ada tanggal acuan (maks hari ini, kosong = hari ini). Mingguan = Senin–Minggu, Bulanan = tanggal 1 s.d. akhir bulan. Periode tidak dikenal = harian. Tanggal salah: "Tanggal wajib diisi" / "Tanggal tidak boleh melebihi hari ini", diarahkan ke laporan hari ini | Laporan bulan lalu tetap bisa dibuka (pilihan 1 b, keputusan Ridho) | Penambahan pesan |
| 90 | HPP (catatan sequence 4.6.5) | Takaran resep × harga_beli | Memakai resep dan harga beli **saat ini**; laporan periode lama ikut berubah jika harga beli atau resep berubah. Catatan "HPP dihitung dari resep dan harga beli saat ini." tampil di layar dan PDF | `detail_transaksi` tidak menyimpan HPP, ERD tetap (pilihan 2 a) | Diusulkan masuk revisi SRS (kolom HPP di detail_transaksi) |
| 91 | Pembulatan HPP | Tidak diatur | Dihitung dalam seperseratus rupiah (bilangan bulat), dibulatkan sekali di total periode ke rupiah terdekat (,50 ke atas). 1 Aren Latte = 6.399,45 → 6.399 | Layar dan PDF selalu sama, tanpa selisih pembulatan float | PRD 8 No 3 terjawab |
| 92 | Menu terjual tanpa resep | Tidak diatur | HPP menu itu 0 + peringatan kuning "HPP [Nama Menu] dihitung 0 karena belum memiliki resep" (nama digabung koma, urut abjad) di layar dan PDF | Pemilik tahu penyebab laba terlalu besar (pilihan 3 a) | Penambahan pesan |
| 93 | Menu terlaris (SCP-005 d) | Tidak diatur jumlahnya | 5 menu hari ini menurut jumlah porsi; seri → nama menu A–Z; menu Hidden yang terjual ikut dihitung | Urutan tetap dan bisa dites (pilihan 5) | Catatan |
| 94 | Periode tanpa transaksi (SRS 6.2 e.4) | Pesan "Belum ada data transaksi untuk periode ini" | Pesan + laporan tetap tampil (biaya operasional, laba minus, rincian pengeluaran). Dashboard: angka 0 + pesan. PDF selalu sama dengan layar | Pengeluaran adalah biaya nyata (pilihan 6 a) | Catatan |
| 95 | Function dan atribut tambahan | — | `DetailTransaksi::getMenuTerjualTanpaResep(periode)`; helper privat `buatPeriode()`, `dataLaporan()`, `jenisPeriode()`, `tanggalAcuan()`, `DetailTransaksi::terjualDalamPeriode()`, `PengeluaranOperasional::dalamPeriode()`; konstanta `LaporanController::PERIODE`; atribut privat `$transaksi`, `$omzet`, `$hpp`, `$biayaOperasional` (dipakai ulang `hitungLabaBersih(periode)`) | Layar dan PDF memakai satu jalur hitung (`dataLaporan()`) | Catatan (function tambahan) |
| 96 | Teks tambahan | — | "Tidak ada pengeluaran operasional pada periode ini"; "Laba Bersih = Omzet − HPP − Biaya Operasional. HPP dihitung dari resep dan harga beli saat ini."; "Dicetak: dd/mm/yyyy HH:mm WIB" (PDF) | Disetujui Ridho | Catatan |
| 97 | Tampilan laporan dan PDF | — | DashboardView = `dashboard/admin` (DashboardAdminView); tanpa grafik (use case 4.3.5); sidebar "Laporan Laba Rugi" (`file-text`); tombol "Ekspor PDF" (`file-down`). PDF: `barryvdh/laravel-dompdf` ^3.1, A4, font bawaan Helvetica, teks ASCII ("-" bukan "−"), tanpa folder `storage/fonts`; nama file `laporan-laba-rugi-{periode}-{awal}[-sd-{akhir}].pdf` | Font bawaan PDF tanpa file font di hosting; Helvetica tidak punya "−" (U+2212) | DESIGN 3.1, 3.3, 3.11, dan 5 disesuaikan |
| 98 | Temuan T1 (S3-04): batas uang fisik tutup kasir (SRS 6.1 e.1, 6.2 e.1) | Uang fisik berupa angka tidak negatif | Validasi mengizinkan uang fisik sampai 4.294.967.295, tetapi kolom `selisih` bertipe INT bertanda (maks 2.147.483.647). Contoh total kas 50.000 + uang fisik 3.000.000.000 → selisih di luar batas kolom; di MySQL (strict) diduga muncul error 500, bukan pesan validasi | Ditemukan dari analisis kode saat S3-04; feature test SQLite tidak bisa mendeteksi (bilangan bulat 64-bit). Bukti menunggu uji manual BB-K17 | Coding diperbaiki di S3-06 (rencana terpisah) |
| 99 | Periode laporan (SRS 6.2 e.4) | "Validasi periode laporan wajib dipilih" | Periode kosong atau tidak dikenal dianggap Harian, tanpa pesan error (layar dan PDF) | Ditemukan saat pencocokan S3-04; perilaku sudah diterapkan di S3-03 (No 89). Diuji BB-R12 dan BB-E07 | Catatan; dibahas di Review Sprint |
| 100 | Temuan T2 (S3-04): pesan keterangan tutup kasir | — | Jika `keterangan` dikirim sebagai array (hanya lewat request buatan, bukan form) dan selisih ≤ 10%, pesan yang muncul "Keterangan wajib diisi karena selisih lebih dari 10%" | Pesan `keterangan.string` memakai kalimat yang sama dengan `keterangan.required`; tidak bisa terjadi lewat form | Catatan |
| 101 | Batas uang fisik tutup kasir (S3-06, perbaikan No 98) | Uang fisik berupa angka tidak negatif (SRS 6.1 e.1) | Bilangan bulat 0–2.147.483.647 (sebelumnya 0–4.294.967.295 di No 77), pesan tetap "Uang fisik harus berupa angka". Karena total kas tidak negatif, selisih (= uang fisik − total kas) tidak pernah melebihi batas atas kolom `selisih` (INT bertanda). Tanpa migration | Menutup Temuan T1 (keputusan Ridho: pesan lama dipakai). Test: `test_uang_fisik_tepat_batas_maksimal_diterima`, `test_uang_fisik_di_atas_batas_maksimal_ditolak`; bukti MySQL lewat uji manual BB-K17 | Coding diperbaiki; PRD 6.5 disesuaikan |
| 102 | Batas kolom angka lain (pengecekan S3-06) | Tidak diatur | Tidak diubah. Secara teori bisa melebihi batas kolom: `detail_transaksi.subtotal` dan `transaksi.total` (INT tanpa tanda, maks 4.294.967.295; harga menu boleh sampai batas itu × jumlah sampai 99), `tutup_kasir.total_kas` (Tunai satu hari > Rp 4,29 miliar), batas bawah `selisih` (Tunai satu hari > Rp 2,15 miliar dengan uang fisik kecil), dan HPP di PHP (takaran × harga beli ekstrem melebihi int 64-bit). Kolom lain aman (divalidasi ≤ batas kolom) | Angka tidak realistis untuk kedai kopi (harga menu Rp 15–25 ribu); keputusan Ridho: cukup dicatat | Catatan |
| 103 | Batasan QRIS (S3-07, PRD 1, SRS 2.5) — **permintaan dosen di luar SRS** | QRIS statis di meja, dikonfirmasi manual kasir | QRIS dinamis lewat Midtrans Core API **Sandbox** (`payment_type: qris`) memakai HTTP client Laravel, tanpa paket baru dan tanpa webhook (InfinityFree memblokir permintaan dari luar; status selalu ditanyakan server kita ke Midtrans). `MIDTRANS_AKTIF=false` → QRIS kembali dikonfirmasi manual persis seperti S2-02 | Permintaan dosen; tes koneksi hosting ke `api.sandbox.midtrans.com` lulus sebelum coding | Diusulkan masuk revisi SRS (batasan 2.5, use case 4.3.2) |
| 104 | Class diagram 4.5.2.2 (S3-07) | TransaksiController tanpa function cek status; tidak ada class gateway | Class baru `MidtransQRIS` «service» (`app/Services`, tanpa route, dipakai TransaksiController): `aktif()`, `buatTagihan(orderId, total)`, `cekStatus(orderId)`, `batalkan(orderId)`, `isLunas(status, orderId, total)`, `bacaStatus()`, `getGalat()`, `nominalSama(grossAmount, total)`. TransaksiController: + `cekStatusQRIS()` (`GET /transaksi/qris/status`, JSON, tidak menyimpan transaksi); `prosesQRIS()`, `konfirmasiQRIS()`, `batalkanPembayaran()` berubah perilaku saat Midtrans aktif (signature tetap); helper privat `konfirmasiQRISMidtrans()`, `simpanQRISMidtrans()`, `tandaiGagalSimpan()`, `tagihanQRIS()`, `tolakJikaQRISBerjalan()`, `akhiriTagihan()`, `lepasTagihanTidakDitemukan()`, `batasBerlaku()`, `buatOrderId()`, `sidikKeranjang()`, `pesanGagalMidtrans()`, `dataLogQRIS()`, `keStrukQRIS()` | Gerbang ke sistem luar dipisah dari controller (keputusan Ridho 1) | Class diagram 4.5.2.2 dilengkapi saat revisi SRS |
| 105 | Sequence 4.6.2 langkah 25–29 (S3-07) | prosesQRIS → info QRIS → kasir menekan konfirmasi | Lifeline baru **Midtrans**: `prosesQRIS()` → `buatTagihan()` (charge, total dari server, berlaku 15 menit) → QR tampil → loop `cekStatusQRIS()` → `cekStatus()` tiap 10 detik (20 detik setelah 3 kali gagal; berhenti saat tab tidak terlihat atau status final) → lunas → browser mengirim `konfirmasiQRIS()` otomatis satu kali → `cekStatus()` ulang → `isLunas()` → `simpanTransaksi()` (tidak berubah) → struk | Pengecekan hanya membaca, penyimpanan lewat konfirmasiQRIS (keputusan Ridho 2) | Sequence 4.6.2 dilengkapi saat revisi SRS |
| 106 | ERD dan jejak pembayaran (S3-07) | Tidak diatur | Tanpa migration: `order_id` (`SPERA-{id_user}-{YmdHis}-{6 acak}`) tidak disimpan di DB; tagihan berjalan di session `qris_midtrans`; transaksi baru disimpan setelah lunas, jadi laporan dan tutup kasir tidak berubah (QRIS tetap tidak masuk total tunai). Satu pembayaran = satu transaksi: `Cache::lock("qris:{order_id}")` + penanda `qris-selesai:{order_id}` di cache 24 jam (session saja tidak cukup karena tidak terkunci) | ERD tetap; cukup untuk sandbox | **Keterbatasan**: jika session hilang setelah pelanggan membayar (logout, sesi habis 120 menit, ganti perangkat), uang tercatat di Midtrans tetapi tidak di POS; jejaknya hanya dashboard Midtrans. Untuk uang sungguhan diusulkan migration kolom `order_id` unik + webhook |
| 107 | Verifikasi lunas (S3-07) | — | `isLunas()`: `transaction_status = settlement`, `payment_type = qris`, `order_id` sama, `gross_amount` sama dengan total server. `gross_amount` dibalas teks ("19000.00") dan dibandingkan persis oleh `nominalSama()` ("19000.50", "1.9e4", "019000.00" ditolak). Tanpa `signature_key` (status diambil langsung dari Midtrans lewat HTTPS). Total selalu dihitung server; data dari browser diabaikan. Kedaluwarsa hanya jika Midtrans menyatakan `expire`, bukan dari jam server, supaya pembayaran di detik terakhir tidak hilang | Koreksi Ridho atas rencana | Catatan |
| 108 | Keranjang dan Tunai saat tagihan berjalan (S3-07) | Tidak diatur | Tambah/ubah/hapus keranjang dan bayar Tunai ditolak: "Selesaikan atau batalkan pembayaran QRIS terlebih dahulu". Menu yang menjadi Hidden tidak dibuang dari keranjang selama tagihan berjalan. Keranjang dan total dicek ulang (sidik keranjang) sebelum menyimpan | Yang disimpan harus sama dengan yang ditagih (keputusan Ridho 4); Tunai diblokir agar QR yang sama tidak ikut dibayar | Catatan |
| 109 | Sudah lunas tetapi gagal disimpan (S3-07) | Tidak diatur | Stok habis / menu berubah / harga berubah setelah pelanggan membayar: transaksi tidak disimpan (stok tidak minus, SRS 6.2 b.5), `Log::warning` "QRIS lunas tetapi transaksi gagal disimpan" (order_id, total, id_user), pesan + tombol "Coba Simpan Lagi" (= `konfirmasiQRIS()`). Batal pada keadaan ini melepas tagihan dan mencatat "QRIS lunas dibatalkan kasir, perlu refund manual". Batal saat sudah lunas (belum gagal) justru menyimpan transaksi | Keputusan Ridho 3 a | Catatan |
| 110 | Kasir tidak terkunci (S3-07) | Tidak diatur | Midtrans menjawab tagihan tidak ditemukan (404) → tagihan dilepas + `Log::warning`; keranjang tetap. Batal lebih dari 5 menit setelah batas berlaku QR saat Midtrans tetap tidak merespons atau menolak key → tagihan dilepas + `Log::warning` "Tagihan QRIS dilepas tanpa jawaban Midtrans, cek di dashboard Midtrans" (order_id, total); keranjang tetap | Keputusan Ridho | Catatan |
| 111 | Pengaturan `.env` dan keamanan key (S3-07) | Tidak diatur | `MIDTRANS_AKTIF` dan `MIDTRANS_SERVER_KEY` lewat `config/services.php`. Aktif = `MIDTRANS_AKTIF=true` dan key tidak kosong (awalan `SB-Mid-server-` tidak diwajibkan). Alamat `https://api.sandbox.midtrans.com` ditulis tetap di kode, jadi alamat produksi tidak terpakai. Key kosong → manual + log (sekali per request); key ditolak (401) → pesan "Server Key Midtrans ditolak, periksa pengaturan MIDTRANS_SERVER_KEY", tidak diam-diam ke manual. Key tidak dikirim ke browser, log, test, atau GitHub; `phpunit.xml` memaksa `MIDTRANS_AKTIF=false` dan key kosong. Respons Midtrans berupa HTML dianggap tidak merespons | Keputusan Ridho 5 dan koreksi | Catatan |
| 112 | Pesan S3-07 | — | "Midtrans tidak merespons, coba lagi atau gunakan Tunai", "Server Key Midtrans ditolak, periksa pengaturan MIDTRANS_SERVER_KEY", "Gagal mengecek status, mencoba lagi…", "Menunggu pembayaran…", "Pembayaran diterima, menyimpan transaksi…", "Pembayaran QRIS belum diterima", "QR kedaluwarsa, silakan pilih QRIS lagi", "Pembayaran QRIS dibatalkan", "Pembayaran QRIS tidak sesuai dengan keranjang", "Pembayaran sudah diterima, tetapi stok [Nama Bahan] tidak mencukupi. Tambah stok lalu coba simpan lagi", "Pembayaran sudah diterima, tetapi transaksi gagal disimpan. Periksa menu di keranjang lalu coba simpan lagi", "Midtrans tidak merespons, pembayaran QRIS belum dibatalkan. Coba lagi", "Tagihan QRIS tidak ditemukan di Midtrans, silakan pilih QRIS lagi", "Tagihan QRIS dilepas tanpa jawaban Midtrans. Cek order di dashboard Midtrans", "Selesaikan atau batalkan pembayaran QRIS terlebih dahulu", "Tautan QR disalin", "Total Tagihan", "Berlaku sampai HH:mm WIB", "Gambar QR gagal dimuat", "Salin tautan QR secara manual" | Disetujui Ridho | Penambahan pesan; PRD 6.4 disesuaikan |
| 113 | Tampilan QRIS Midtrans (S3-07) | PembayaranView: `tampilkanInfoQRIS()`, `tampilkanTombolKonfirmasi()` | Saat tagihan berjalan, bagian QRIS diganti `transaksi/qris-midtrans` (`tampilkanQRMidtrans()`, `tampilkanStatusPembayaran()`, `salinTautanQR()`): gambar QR dari Midtrans, Total Tagihan, "Berlaku sampai HH:mm WIB", status, tombol "Salin Tautan QR" (ikon `copy`), "Batal", dan "Coba Simpan Lagi" (hanya saat gagal disimpan); tanpa tombol konfirmasi manual. Toast "Tautan QR disalin" dibuat di partial dengan gaya `x-toast` sukses (komponen `x-toast` hanya dari session). Clipboard ditolak → kotak teks tautan untuk disalin manual. Gambar gagal dimuat → pesan. Tombol QRIS nonaktif setelah diklik. Halaman dibuka ulang → modal muncul lagi dan langsung mengecek status. Kotak peringatan "Mode uji coba" (ketentuan awal 8) **dihapus** atas keputusan Ridho | Mode Midtrans mati: tampilan sama dengan S2-02 | DESIGN 3.6 dan 5 disesuaikan |
| 114 | Risiko S3-07 | — | (1) **QR sandbox jangan dibayar dengan aplikasi e-wallet/m-banking asli**; layar tidak lagi memuat peringatan (No 113), jadi disampaikan lisan saat demo dan di DEPLOY 10. (2) Session hilang setelah membayar (No 106). (3) Logout saat menunggu dibiarkan (keputusan Ridho 7). (4) Bergantung pada layanan luar; tiap cek = 1 hit hosting + 1 panggilan Midtrans (batas hit InfinityFree). (5) Dua klik QRIS yang benar-benar bersamaan bisa membuat 2 tagihan; yang tidak tampil kedaluwarsa sendiri. (6) Log "key kosong" ditulis sekali per request selama salah pengaturan | — | Catatan risiko; dibahas di Review Sprint |
| 115 | Temuan: Ekspor PDF gagal di hosting (S3-08) | — | Ditemukan saat uji muat paket pembaruan hosting (`deploy/_uji`). dompdf memakai `base_path('public')` jika `dompdf.public_path` kosong; di hosting folder itu tidak ada (isi public berada di `htdocs/`, diatur `usePublicPath()` di `htdocs/index.php`), sehingga Ekspor PDF gagal "Cannot resolve public path" (HTTP 500). Perbaikan: `AppServiceProvider` mengisi `dompdf.public_path` dengan `public_path()` tepat saat dompdf dibuat (`beforeResolving`), jadi selalu mengikuti lokasi public yang berlaku (lokal: `public/`, hosting: `htdocs/`). Tidak perlu membuat folder `app_spera/public` | Lokasi public hosting berbeda dari struktur standar Laravel | Perbaikan teknis; tidak mengubah fitur, tampilan, atau isi PDF |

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

## Sprint 2

| ID | Tugas | Acuan SRS | Branch | Status | Tanggal selesai |
|---|---|---|---|---|---|
| S2-01 | Kelola Data Bahan Baku & Resep: daftar bahan + stok, tambah/ubah, peringatan stok menipis, hapus dengan cek resep, daftar menu tanpa resep, simpan/ubah/hapus resep, data awal bahan baku dan resep | 4.1 SCP-004 a–f, 4.3.4, 4.4.4, 4.5.2.4, 4.6.4, 5.1.1 d, 6.1 d, 6.2 d | sprint2-bahan-baku | Selesai | 2026-12-16 |
| S2-02 | Transaksi Penjualan: grid menu aktif, validasi stok + label "Habis", keranjang + catatan, total otomatis, bayar Tunai/QRIS, batal, simpan transaksi + kurangi stok otomatis, struk digital | 4.1 SCP-002 a–j, 4.3.2, 4.4.2, 4.5.2.2, 4.6.2, 5.1.1 b/e/f, 5.1.2.1 c/h, 6.1 b, 6.2 b | sprint2-transaksi | Selesai | 2026-12-16 |
| S2-03 | Pengujian Sprint 2: feature test (white box + basis path) dan skenario black box SCP-004 dan SCP-002, termasuk uji manual Sprint 1 yang tertunda | Pertemuan 14 | sprint2-testing | Selesai (otomatis); uji manual menyusul | 2026-12-16 |

### Hasil test
| Tanggal | Perintah | Hasil |
|---|---|---|
| 2026-12-16 | `php artisan test` | S2-01: 190 test, 788 assertions, lulus (+92 test dari Sprint 1: bahan baku, model bahan baku, resep, model resep, seeder); `npm run build` berhasil |
| 2026-12-16 | `php artisan test` | S2-02 tahap 1 (POS, label Habis, keranjang): 246 test, 993 assertions, lulus |
| 2026-12-16 | `php artisan test` | S2-02 tahap 2 (pembayaran Tunai/QRIS, simpan transaksi, struk): 278 test, 1149 assertions, lulus (+32 test `PembayaranTest`); `npm run build` berhasil; cek browser oleh Ridho sesuai (stok setelah 1 Aren Latte: Biji Kopi 9982, Susu UHT 19966, Creamer 5991,92, SKM 5438,95, Sirup Gula Aren 2983, Cup 999) |
| 2026-12-16 | `php artisan test` | S2-03: 283 test, 1162 assertions, lulus (+5 test: basis path validasiStok jalur 7–9, simpanTransaksi jalur 1, nama bahan berisi HTML) |

### File S2-01
`BahanBakuController`, `ResepController`, model `BahanBaku` dan `Resep` (baru), `Menu` (relasi `resep()` dan `getMenuTanpaResep()`),
`BahanBakuSeeder`, `ResepSeeder`, `DatabaseSeeder`, `MenuSeeder` (Bomberry ke Kopi), view `bahan-baku/index`, `bahan-baku/form`,
`resep/index`, `resep/form`, sidebar `layouts/app`, dashboard admin, `resources/js/app.js` (ikon `package`, `book-open`), `routes/web.php`,
test `BahanBakuTest`, `BahanBakuModelTest`, `ResepTest`, `ResepModelTest`, `DatabaseSeederTest`. Deviasi: No 37–51.

### File S2-02
`TransaksiController`, `ValidasiStokController`, model `Transaksi` (baru), `BahanBaku` (`cekStok()`, `kurangiStok()`, `keSeperseratus()`),
`DetailTransaksi` (`simpan()`, `hitungSubtotal()`, relasi `transaksi()`), `User` (relasi `transaksi()`), view `transaksi/index`,
`transaksi/tambah`, `transaksi/pembayaran`, `transaksi/struk`, `components/modal`, sidebar `layouts/app`, `dashboard/admin`,
`dashboard/kasir`, `resources/js/app.js` (ikon `shopping-cart`, `minus`, `banknote`, `qr-code`), `routes/web.php`,
test `TransaksiTest`, `TransaksiModelTest`, `ValidasiStokTest`, `PembayaranTest`. Deviasi: No 52–72.

### Daftar screenshot Sprint 2
- [ ] Daftar bahan baku dengan baris kuning dan badge "Menipis"
- [ ] Modal tambah bahan baku: kosong, error validasi, dan mode ubah terisi
- [ ] Toast "Data bahan baku berhasil disimpan" dan toast peringatan "Stok [Nama Bahan] menipis, segera belanja!"
- [ ] Modal "Hapus Bahan Baku" dan toast hapus ditolak berisi nama menu
- [ ] Halaman Mapping Resep (Menu Belum Memiliki Resep dan Resep Tersimpan)
- [ ] Form Buat Resep dengan beberapa baris bahan
- [ ] Error takaran di baris yang salah
- [ ] Form Ubah Resep terisi resep tersimpan
- [ ] Modal "Hapus Resep" dan toast "Resep berhasil dihapus"
- [ ] Isi tabel `bahan_baku` dan `resep` di phpMyAdmin setelah seeder
- [ ] Coding BahanBakuController, ResepController, model BahanBaku dan Resep
- [ ] Hasil `php artisan route:list` dan `php artisan test`
- [ ] Halaman POS: grid menu dengan label "Habis", keranjang dengan dua baris catatan berbeda
- [ ] Modal Tambah Pesanan dan modal "Hapus [Nama Menu] dari keranjang?"
- [ ] Modal Pembayaran Tunai: "Uang kurang Rp [X]", "Uang Pas, tidak ada kembalian", kembalian, peringatan "Uang kembalian tidak tersedia"
- [ ] Modal QRIS: "Silakan scan QRIS di meja" dan tombol "Konfirmasi Pembayaran Diterima"
- [ ] Toast "Stok [Nama Bahan] tidak mencukupi" saat bayar
- [ ] Struk Tunai terakhir, struk QRIS, dan struk lama (tanpa uang diterima/kembalian)
- [ ] Tabel `transaksi`, `detail_transaksi`, dan `bahan_baku` sebelum dan sesudah transaksi (phpMyAdmin)
- [ ] Coding TransaksiController (`simpanTransaksi()`) dan ValidasiStokController
- [ ] Hasil `php artisan test --testdox` (Sprint 2)
- [ ] Uji manual Sprint 2 sesuai `docs/PENGUJIAN.md` Sprint 2 bagian 3.4

### Skenario black box Sprint 2 (rincian di `docs/PENGUJIAN.md` bagian Sprint 2)
| No | Skenario | Hasil yang diharapkan | Status |
|---|---|---|---|
| 1 | SCP-004: BB-B01–B28 (28 skenario) | Sesuai SRS 6.1 d / 6.2 d (`docs/PENGUJIAN.md` Sprint 2 2.5) | 27 lulus otomatis; 22 menunggu uji manual (1 di antaranya manual saja) |
| 2 | SCP-002: BB-T01–T33 (33 skenario) | Sesuai SRS 6.1 b / 6.2 b (`docs/PENGUJIAN.md` Sprint 2 2.6) | 31 lulus otomatis; 25 menunggu uji manual (2 di antaranya manual saja) |
| 3 | Non-fungsional: BB-N04–N05 (2 skenario) | SRS 5.1.2 c, tampilan tablet (`docs/PENGUJIAN.md` Sprint 2 2.7) | 2 menunggu uji manual |
| 4 | White box basis path: `validasiStok()` V(G)=9, `simpanTransaksi()` V(G)=4 | Semua jalur independen teruji (`docs/PENGUJIAN.md` Sprint 2 1.2) | 13/13 jalur lulus |

Catatan deviasi Sprint 2 dilanjutkan di tabel catatan deviasi Sprint 1 (mulai No 37).

## Sprint 3

| ID | Tugas | Acuan SRS | Branch | Status | Tanggal selesai |
|---|---|---|---|---|---|
| S3-01 | Tutup Kasir: total tunai ideal, input uang fisik, selisih otomatis, keterangan wajib dan anomali jika > 10% | 4.1 SCP-005 a–b, 4.3.5, 4.5.2.5, 4.6.5, 5.1.3 f, 6.1 e, 6.2 e | sprint3-tutup-kasir | Selesai | 2026-12-22 |
| S3-02 | Pengeluaran Operasional: form kategori, nominal, tanggal, keterangan + validasi | 4.1 SCP-005 c, 4.3.5, 4.5.2.5, 4.6.5, 6.1 e.3–4, 6.2 e.3 | sprint3-pengeluaran | Selesai | 2026-12-22 |
| S3-03 | Dashboard, Laba Rugi, Ekspor PDF | 4.1 SCP-005 d–f, 4.3.5, 4.5.2.5, 4.6.5, 5.1.2.1 d, 6.1 e.5, 6.2 e.4 | sprint3-laporan | Selesai | 2026-12-22 |
| S3-04 | Pengujian Sprint 3: feature test (white box + basis path) dan skenario black box SCP-005 | Pertemuan 14 | sprint3-testing | Selesai (otomatis); uji manual menyusul | 2026-12-22 |
| S3-05 | Perbarui paket lama hasil `composer audit` (27 advisory di 8 paket lama: guzzlehttp/guzzle, league/commonmark, symfony/error-handler, http-foundation, http-kernel, mailer, mime, routing; bukan dari paket dompdf). **Dikerjakan sebelum hosting diperbarui**, rencana dibuat terpisah | — (pemeliharaan) | sprint3-perbaikan | Selesai | 2026-12-22 |
| S3-06 | Perbaiki Temuan T1: batas validasi uang fisik vs kolom `selisih` (deviasi No 98), rencana dibuat terpisah | 6.1 e.1, 6.2 e.1 | sprint3-perbaikan | Selesai | 2026-12-22 |
| S3-07 | Pembayaran QRIS lewat Midtrans Sandbox. **Permintaan dosen di luar SRS.** Tahap 1: sambungan Core API + test `Http::fake()`; Tahap 2: layar QR + cek status berkala. Bisa dimatikan lewat `MIDTRANS_AKTIF` | Di luar SRS; menyentuh SCP-002 g–i, 4.3.2, 4.5.2.2, 4.6.2, 6.2 b.3–5 (mengganti batasan QRIS statis) | sprint3-midtrans | Selesai (otomatis + cek browser Ridho); uji manual lain menyusul | 2026-12-23 |
| S3-08 | Perbaiki Ekspor PDF di hosting: `dompdf.public_path` mengikuti `public_path()` (temuan uji muat paket pembaruan, deviasi No 115) | 4.1 SCP-005 f, 5.1.2.1 d | sprint3-perbaikan-pdf | Selesai (otomatis + uji muat lokal); cek di hosting menyusul | 2026-12-23 |

### Hasil test
| Tanggal | Perintah | Hasil |
|---|---|---|
| 2026-12-22 | `php artisan test` | S3-01: 317 test, 1271 assertions, lulus (+34 test: `TutupKasirTest`, `TutupKasirModelTest`); `npm run build` berhasil; cek browser oleh Ridho sesuai |
| 2026-12-22 | `php artisan test` | S3-02: 348 test, 1401 assertions, lulus (+31 test: `PengeluaranTest`, `PengeluaranModelTest`); `npm run build` berhasil; cek browser oleh Ridho sesuai |
| 2026-12-22 | `php artisan test` | S3-03 tahap 1 (dashboard, laba rugi): 374 test, 1501 assertions, lulus; `npm run build` berhasil; cek browser oleh Ridho sesuai |
| 2026-12-22 | `php artisan test` | S3-03 tahap 2 (ekspor PDF): 383 test, 1553 assertions, lulus (+35 test dari S3-02: `LaporanTest`, `LaporanModelTest`); ekspor PDF bulanan 880 transaksi + 60 pengeluaran 0,17–0,30 detik (SQLite test; batas SRS 5.1.2.1 d 3 detik); `npm run build` berhasil; cek browser oleh Ridho sesuai. `vendor/` 8.960 → 9.282 file (+322) |
| 2026-12-22 | `php artisan test` | S3-04: 399 test, 1612 assertions, lulus (+16 test: batas 10%, keterangan 16.000 karakter, basis path `hitungSelisih()`/`cekSelisihBesar()`/`hitungLabaBersih()`, batas nominal, tanggal acuan kosong/hari ini, mingguan dengan acuan hari Minggu, PDF periode tidak dikenal, menu Hidden di menu terlaris, HPP memakai harga beli saat ini) |
| 2026-12-22 | `php artisan test` | S3-06: 401 test, 1623 assertions, lulus (+2 test: uang fisik tepat 2.147.483.647 diterima; 2.147.483.648 dan 3.000.000.000 ditolak) |
| 2026-12-22 | `composer update … --with-dependencies`, `composer audit`, `php artisan test` | S3-05: 9 paket diperbarui sama dengan `--dry-run` (guzzlehttp/guzzle 8.7.0 → 8.8.1, guzzlehttp/psr7 3.6.1 → 3.7.0, league/commonmark 2.10.12 → 2.11.1, symfony/error-handler, http-foundation, http-kernel, mailer, mime, routing v7.4.26 → v7.4.27); `composer.json` tidak berubah; `composer audit`: "No security vulnerability advisories found" (sebelumnya 27 advisory: 8 high, 15 medium, 4 low); 401 test, 1623 assertions, lulus |
| 2026-12-23 | `php artisan test` | S3-07 tahap 1 (sambungan Midtrans Sandbox): 457 test, 1870 assertions, lulus (+56 test `MidtransQRISTest`, semua permintaan Midtrans dipalsukan `Http::fake()` + `preventStrayRequests()`, key palsu); test lama tidak diubah |
| 2026-12-23 | `php artisan test`, `npm run build` | S3-07 tahap 2 (layar QR, 404, lepas paksa): 465 test, 1953 assertions, lulus (`MidtransQRISTest` 64 test); `npm run build` berhasil; kotak "Mode uji coba" dihapus (keputusan Ridho), test tetap 465/1953; cek browser oleh Ridho sesuai (QR tampil, dibayar di QRIS Simulator, struk muncul otomatis) |
| 2026-12-23 | `php artisan test` | S3-08 (dompdf public path): 466 test, 1960 assertions, lulus (+1 test `test_ekspor_pdf_jalan_saat_folder_public_dipindah_seperti_hosting`: lokasi public dipindah ke folder lain dan `base_path('public')` tidak ada; tanpa perbaikan gagal 500 "Cannot resolve public path", dengan perbaikan lulus); test lama tidak diubah |
| 2026-12-23 | `scripts/build-deploy.ps1`, uji muat `deploy/_uji` | S3-08: paket pembaruan dibangun ulang; uji muat dengan pengaturan produksi tanpa paket dev dan **tanpa folder `app_spera/public`**: PDF laba rugi berhasil dibuat |

### File S3-01
`TutupKasirController`, model `TutupKasir` (baru), `Transaksi` (`getTotalTunai()`), `User` (relasi `tutupKasir()`),
view `tutup-kasir/index`, sidebar `layouts/app`, `resources/js/app.js` (ikon `wallet`), `routes/web.php`,
test `TutupKasirTest`, `TutupKasirModelTest`, `deploy-template/.env.production.example` (`LOG_LEVEL=warning`),
`docs/DEPLOY.md` (bagian 8 langkah 5). Deviasi: No 73–81.

### File S3-02
`PengeluaranController`, model `PengeluaranOperasional` (baru), `User` (relasi `pengeluaranOperasional()`),
view `pengeluaran/create`, sidebar `layouts/app`, `resources/js/app.js` (ikon `receipt`), `routes/web.php`,
test `PengeluaranTest`, `PengeluaranModelTest`. Deviasi: No 82–87.

### File S3-03
`LaporanController` (baru), model `Transaksi` (`getByPeriode()`), `DetailTransaksi` (`hitungHPP()`,
`getMenuTerlaris()`, `getMenuTerjualTanpaResep()`), `PengeluaranOperasional` (`getByPeriode()`, `getTotal()`),
view `dashboard/admin`, `laporan/laba-rugi`, `laporan/pdf` (baru), sidebar `layouts/app`,
`resources/js/app.js` (ikon `file-text`, `file-down`), `routes/web.php`, `composer.json` dan `composer.lock`
(`barryvdh/laravel-dompdf` ^3.1: laravel-dompdf v3.1.2, dompdf v3.1.6, php-font-lib 1.0.2, php-svg-lib 1.0.2,
masterminds/html5 2.13.0, sabberworm/php-css-parser v9.5.0; dipasang sebagai zip/dist),
test `LaporanTest`, `LaporanModelTest`. Deviasi: No 88–97.

### File S3-07 (permintaan dosen di luar SRS)
`app/Services/MidtransQRIS.php` (baru), `TransaksiController` (`prosesQRIS()`, `konfirmasiQRIS()`,
`batalkanPembayaran()` diubah; `cekStatusQRIS()` baru; blokir keranjang/Tunai saat tagihan berjalan),
`config/services.php` (`midtrans.aktif`, `midtrans.server_key`), `routes/web.php` (`GET /transaksi/qris/status`),
view `transaksi/pembayaran` (cabang Midtrans) dan `transaksi/qris-midtrans` (baru), `resources/js/app.js`
(komponen Alpine `qrisMidtrans`, ikon `copy`), `.env.example` dan `deploy-template/.env.production.example`
(`MIDTRANS_AKTIF=false`, `MIDTRANS_SERVER_KEY=` kosong), `phpunit.xml` (`MIDTRANS_AKTIF=false`,
`MIDTRANS_SERVER_KEY` kosong), test `MidtransQRISTest` (baru). Tanpa paket baru, tanpa migration. Deviasi: No 103–114.

### File S3-08
`app/Providers/AppServiceProvider.php` (`dompdf.public_path` = `public_path()`), test `LaporanTest` (+1 test),
`docs/DEPLOY.md`. Tanpa paket baru, tanpa migration. Deviasi: No 115.

### Daftar screenshot Sprint 3
- [ ] Halaman Tutup Kasir: form kosong dengan Total Tunai Seharusnya
- [ ] Pratinjau selisih (Lebih / Kurang / Pas)
- [ ] Peringatan merah selisih > 10% dan error "Keterangan wajib diisi karena selisih lebih dari 10%"
- [ ] Toast "Tutup kasir berhasil disimpan"
- [ ] Data tutup kasir tersimpan dengan badge "Anomali"
- [ ] Baris "Anomali tutup kasir" di `storage/logs/laravel.log`
- [ ] Isi tabel `tutup_kasir` di phpMyAdmin
- [ ] Halaman 403 saat Kasir membuka `/admin/tutup-kasir`
- [ ] Coding TutupKasirController dan model TutupKasir
- [ ] Form Pengeluaran Operasional kosong (tanggal terisi hari ini)
- [ ] Error validasi pengeluaran dengan isian lama tetap ada
- [ ] Toast "Pengeluaran berhasil dicatat"
- [ ] Isi tabel `pengeluaran_operasional` di phpMyAdmin
- [ ] Halaman 403 saat Kasir membuka `/admin/pengeluaran/create`
- [ ] Coding PengeluaranController dan model PengeluaranOperasional
- [ ] Dashboard Admin berisi data (omzet, jumlah transaksi, menu terlaris) dan dashboard kosong (angka 0 + pesan)
- [ ] Laporan Laba Rugi Harian: 1 Aren Latte + pengeluaran Rp 5.000 → 19.000 / 6.399 / 5.000 / 7.601
- [ ] Laporan Mingguan (Senin–Minggu) dan Bulanan dengan tanggal acuan bulan lalu
- [ ] Laporan dengan laba minus ("−Rp X" merah)
- [ ] Peringatan "HPP [Nama Menu] dihitung 0 karena belum memiliki resep"
- [ ] Toast "Tanggal tidak boleh melebihi hari ini"
- [ ] File PDF terbuka (harian dan bulanan, termasuk laba minus "-Rp X")
- [ ] Halaman 403 saat Kasir membuka `/admin/laporan/laba-rugi`
- [ ] Coding LaporanController dan `DetailTransaksi::hitungHPP()`
- [ ] Hasil `php artisan test`
- [ ] Hasil `php artisan test --testdox` (bagian TutupKasir, Pengeluaran, Laporan)
- [ ] BB-K02 (pratinjau Lebih/Kurang/Pas dan kotak merah), BB-K06/BB-K07 (pesan keterangan), BB-K08 (badge Anomali + baris `laravel.log`), BB-K13 (toast kuning), BB-K17 (pesan validasi setelah perbaikan S3-06)
- [ ] BB-P01, BB-P11 (semua pesan sekaligus), BB-P02 (toast)
- [ ] BB-D01, BB-D02
- [ ] BB-R01, BB-R02 (laba minus merah), BB-R04, BB-R05/BB-R06 (periode mingguan), BB-R10 (toast tanggal)
- [ ] BB-E02 dan BB-E03 (file PDF terbuka)
- [ ] BB-A02 (403), BB-N06 (tab Network), BB-N08 (tampilan tablet)
- [ ] Uji manual Sprint 3 sesuai `docs/PENGUJIAN.md` Sprint 3 bagian 3.2
- [ ] S3-07: layar QR Midtrans (gambar QR, Total Tagihan, "Berlaku sampai HH:mm WIB", "Menunggu pembayaran…")
- [ ] S3-07: QRIS Simulator Midtrans dengan tautan QR tertempel, lalu struk QRIS yang muncul otomatis
- [ ] S3-07: toast "Tautan QR disalin", pesan blokir keranjang, pesan + tombol "Coba Simpan Lagi"
- [ ] S3-07: tab Network berisi `qris/status` tiap 10 detik; dashboard Midtrans Sandbox (order settlement dan cancel)
- [ ] S3-07: baris `transaksi` QRIS + stok `bahan_baku` sesudah bayar (phpMyAdmin); hasil `php artisan test --filter=MidtransQRISTest`

### Skenario black box Sprint 3 (rincian di `docs/PENGUJIAN.md` bagian Sprint 3)
| No | Skenario | Hasil yang diharapkan | Status |
|---|---|---|---|
| 1 | Tutup Kasir: BB-K01–K18 (18 skenario) | Sesuai SRS 6.1 e.1–2 / 6.2 e.1–2 (`docs/PENGUJIAN.md` Sprint 3 2.9) | 15 lulus otomatis; 15 menunggu uji manual (3 di antaranya manual saja; BB-K17 mendapat test otomatis di S3-06) |
| 2 | Pengeluaran Operasional: BB-P01–P14 (14 skenario) | Sesuai SRS 6.1 e.3–4 / 6.2 e.3 (2.10) | 12 lulus otomatis; 10 menunggu uji manual (2 di antaranya manual saja) |
| 3 | Dashboard: BB-D01–D04 (4 skenario) | Sesuai SCP-005 d, 6.2 e.4 (2.11) | 4 lulus otomatis; 2 menunggu uji manual |
| 4 | Laporan Laba Rugi: BB-R01–R17 (17 skenario) | Sesuai SCP-005 e, 6.1 e.5 / 6.2 e.4 (2.12) | 16 lulus otomatis; 11 menunggu uji manual (1 di antaranya manual saja) |
| 5 | Ekspor PDF: BB-E01–E09 (9 skenario) | Sesuai SCP-005 f, 5.1.2.1 d (2.13) | 8 lulus otomatis; 7 menunggu uji manual (1 di antaranya manual saja) |
| 6 | Hak akses: BB-A01–A03 (3 skenario) | SRS 5.1.3 b, d (2.14) | 3 lulus otomatis; 3 menunggu uji manual |
| 7 | Non-fungsional: BB-N06–N08 (3 skenario) | SRS 5.1.2 b, 5.1.2.1 d, tampilan tablet (2.15) | 1 lulus otomatis; 3 menunggu uji manual (2 di antaranya manual saja) |
| 8 | White box basis path: `simpan()` V(G)=6, `hitungSelisih()` V(G)=2, `cekSelisihBesar()` V(G)=3, `store()` + `validasiInput()` V(G)=7, `labaRugi()` V(G)=6, `hitungOmzet()`/`hitungHPP()`/`hitungBiayaOperasional()` V(G)=1, `DetailTransaksi::hitungHPP()` V(G)=2, `hitungLabaBersih()` V(G)=4 | Semua jalur yang mungkin terjadi teruji (`docs/PENGUJIAN.md` Sprint 3 1.2) | 32/32 jalur lulus (6 jalur ditutup test baru S3-04; 1 jalur `store()` tidak mungkin terjadi) |
| 9 | S3-07 QRIS Midtrans Sandbox (permintaan dosen di luar SRS): BB-Q01–Q23 (23 skenario) | `docs/PENGUJIAN.md` bagian S3-07 | 18 lulus otomatis; 6 berstatus Lulus (4 otomatis saja + BB-Q01, BB-Q02 dari cek browser Ridho); 17 menunggu uji manual (5 di antaranya manual saja) |

Catatan deviasi Sprint 3 dilanjutkan di tabel catatan deviasi Sprint 1 (mulai No 73).

## Sprint 4 (belum aktif)
Pengujian menyeluruh white box dan black box, perbaikan.
