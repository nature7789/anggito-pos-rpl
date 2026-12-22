# PRD — Spera POS

Product Requirements Document ini adalah ringkasan siap-coding dari **Dokumen SRS UTS RPL**
(`docs/SRS.pdf`, Revisi 1, 17 November 2026). Jika ada perbedaan, **SRS yang berlaku** dan
perbedaannya harus ditanyakan.

---

## 1. Ringkasan Produk

| Item | Isi |
|---|---|
| Nama aplikasi | **Spera POS** |
| Nama sistem (dokumen) | Sistem Point of Sale (POS) UMKM Street Coffee Tambak Boyo |
| Jenis | Aplikasi web, Laravel MVC, MySQL |
| Pengguna | Pemilik Toko (Admin) dan Karyawan (Kasir) |
| Layar | Desktop/laptop minimal 1366×768 dan tablet landscape |
| Bahasa | Bahasa Indonesia |
| Batasan | QRIS statis di meja (konfirmasi manual kasir), struk digital di layar, butuh internet. Tambahan S3-07 (**permintaan dosen di luar SRS**): QRIS dinamis lewat Midtrans **Sandbox**, aktif hanya jika `MIDTRANS_AKTIF=true` (lihat 4.4 poin 4) |

## 2. Fitur dan Pembagian Sprint

| ID | Fitur | Pengguna | Sprint |
|---|---|---|---|
| SCP-001 | Autentikasi Sistem | Admin dan Kasir | **Sprint 1** |
| SCP-003 | Mengelola Data Menu | Admin | **Sprint 1** |
| — | Implementasi database lengkap (9 tabel ERD) | — | **Sprint 1** |
| SCP-004 | Mengelola Data Bahan Baku & Resep | Admin | Sprint 2 |
| SCP-002 | Mengelola Transaksi Penjualan | Kasir dan Admin | Sprint 2 |
| SCP-005 | Mengelola Laporan & Keuangan | Admin | Sprint 3 |
| — | Pembayaran QRIS Midtrans Sandbox (S3-07, permintaan dosen di luar SRS) | Kasir dan Admin | Sprint 3 |
| — | Pengujian white box dan black box, perbaikan | — | Sprint 4 |

Hak akses (SRS 2.4 dan 5.1.3): **Kasir** hanya SCP-001 dan SCP-002. **Admin** semua fitur.

---

## 3. Database (sesuai ERD SRS 4.5.1)

Seluruh 9 tabel dibuat pada Sprint 1 (tugas S1-02), karena tabel transaksi dibutuhkan
untuk cek riwayat transaksi saat menghapus menu. Kolom `created_at` dan `updated_at`
boleh ditambahkan Laravel. Tabel bawaan Laravel (`sessions`, `cache`, `jobs`, dll.) tetap ada.

### 3.1 users
| Kolom | Tipe | Keterangan |
|---|---|---|
| id_user | bigint unsigned, PK, auto increment | |
| nama | varchar(100) | |
| username | varchar(20), unique | huruf kecil + angka, 4–20 karakter |
| password | varchar(255) | hash bcrypt |
| role | enum('admin','kasir') | |
| remember_token | varchar(100), nullable | bawaan Laravel |

### 3.2 kategori_menu
| Kolom | Tipe | Keterangan |
|---|---|---|
| id_kategori | bigint unsigned, PK | |
| nama_kategori | varchar(50), unique | data awal: **Kopi**, **Non-Kopi** |

### 3.3 menu
| Kolom | Tipe | Keterangan |
|---|---|---|
| id_menu | bigint unsigned, PK | |
| id_kategori | FK → kategori_menu.id_kategori | on delete **restrict** |
| nama_menu | varchar(50), unique | |
| harga | int unsigned | > 0 |
| gambar | varchar(255), nullable | path file di `storage/app/public/menu` |
| status | enum('Aktif','Hidden'), default 'Aktif' | |

### 3.4 transaksi
| Kolom | Tipe | Keterangan |
|---|---|---|
| id_transaksi | bigint unsigned, PK | |
| id_user | FK → users.id_user | on delete restrict (kasir yang mencatat) |
| tanggal | datetime | diisi otomatis |
| total | int unsigned | |
| metode_pembayaran | enum('Tunai','QRIS') | |

### 3.5 detail_transaksi
| Kolom | Tipe | Keterangan |
|---|---|---|
| id_detail | bigint unsigned, PK | |
| id_transaksi | FK → transaksi.id_transaksi | on delete cascade |
| id_menu | FK → menu.id_menu | on delete **restrict** (menu terjual tidak boleh terhapus) |
| jumlah | int unsigned | ≥ 1 |
| harga | int unsigned | harga satuan saat transaksi |
| subtotal | int unsigned | harga × jumlah |
| catatan | varchar(100), nullable | |

### 3.6 bahan_baku
| Kolom | Tipe | Keterangan |
|---|---|---|
| id_bahan_baku | bigint unsigned, PK | |
| nama_bahan | varchar(50), unique | |
| satuan | enum('gram','ml','pcs') | |
| stok | decimal(10,2) | ≥ 0 |
| stok_minimum | decimal(10,2) | ≥ 0 |
| harga_beli | int unsigned | > 0 |

### 3.7 resep
| Kolom | Tipe | Keterangan |
|---|---|---|
| id_resep | bigint unsigned, PK | |
| id_menu | FK → menu.id_menu | on delete cascade |
| id_bahan_baku | FK → bahan_baku.id_bahan_baku | on delete **restrict** |
| jumlah_bahan | decimal(10,2) | > 0 |
| | unique(id_menu, id_bahan_baku) | satu bahan sekali per menu |

### 3.8 tutup_kasir
| Kolom | Tipe | Keterangan |
|---|---|---|
| id_tutup_kasir | bigint unsigned, PK | |
| id_user | FK → users.id_user | |
| tanggal | date | |
| total_kas | int unsigned | total tunai menurut sistem |
| uang_fisik | int unsigned | |
| selisih | int (boleh negatif) | uang_fisik − total_kas |
| keterangan | text, nullable | wajib jika selisih > 10% |

### 3.9 pengeluaran_operasional
| Kolom | Tipe | Keterangan |
|---|---|---|
| id_pengeluaran | bigint unsigned, PK | |
| id_user | FK → users.id_user | |
| kategori | enum('Es Batu','Listrik','Gas','Kemasan','Lain-lain') | |
| tanggal | date | ≤ hari ini |
| jumlah | int unsigned | > 0 |
| keterangan | varchar(255), nullable | |

### 3.10 Relasi
users 1–N transaksi, users 1–N tutup_kasir, users 1–N pengeluaran_operasional,
kategori_menu 1–N menu, transaksi 1–N detail_transaksi, menu 1–N detail_transaksi,
menu 1–N resep, bahan_baku 1–N resep.

### 3.11 Data awal (seeder)
| Data | Isi |
|---|---|
| Akun admin | nama `Administrator`, username `admin`, password `Admin#123`, role admin |
| Akun kasir | nama `Kasir 1`, username `kasir1`, password `Kasir#123`, role kasir |
| Kategori | Kopi, Non-Kopi |
| Menu Kopi | Americano 15.000; Aren Latte 19.000; Vanilla Latte 19.000; Pinky Latte 19.000; Bomberry 20.000 |
| Menu Non-Kopi | Matcha Latte 20.000; Red Velvet 18.000; Sp Pure 22.000 |

Bomberry dipindah dari Non-Kopi ke Kopi pada Sprint 2 (2026-12-16), karena resepnya memakai
Biji Kopi (data pemilik, lihat resep di bawah).

Menu seeder tanpa gambar (kolom `gambar` null, tampilan memakai placeholder).

#### Bahan baku dan resep (Sprint 2, `BahanBakuSeeder` dan `ResepSeeder`)
**Sumber data:** data asli dari pemilik Spera (diterima 2026-12-16), kecuali stok awal
Matcha Bubuk dan Bubuk Red Velvet yang masih perkiraan.

**Aturan konversi:**
- `harga_beli` = harga per satu satuan (per gram / ml / pcs) = harga kemasan ÷ isi kemasan,
  dibulatkan ke rupiah terdekat (kolom `harga_beli` bilangan bulat).
- Stok, stok minimum, dan takaran resep memakai satuan yang sama.
- **Air tidak dimasukkan sebagai bahan baku.** Biaya galon dicatat sebagai pengeluaran
  operasional (Sprint 3).
- **Susu magic tidak dibuat sebagai bahan baku**, tetapi diuraikan ke bahan mentahnya.
  1 adonan = Susu UHT 400 ml + Creamer 95 g + SKM 130 g + air panas 400 ml → 1 liter susu magic,
  sehingga **1 ml susu magic = Susu UHT 0,4 ml + Creamer 0,095 g + SKM 0,13 g**
  (air panas tidak dicatat). Takaran dibulatkan 2 angka desimal.

**Bahan baku:**

| nama_bahan | satuan | stok | stok_minimum | harga_beli | Sumber / konversi |
|---|---|---|---|---|---|
| Biji Kopi | gram | 10.000 | 1.000 | 150 | Rp 150.000 / kg |
| Susu UHT | ml | 20.000 | 5.000 | 19 | 20 kotak 1 L, minimum 5 kotak; Rp 19.000 / L |
| Creamer | gram | 6.000 | 2.000 | 70 | Rp 70.000 / kg |
| SKM | gram | 5.450 | 2.180 | 17 | 10 pouch 545 g, minimum 4 pouch; Rp 9.000 / pouch = Rp 16,51 / g → 17 |
| Cup 14 oz + Tutup Strawless | pcs | 1.000 | 200 | 770 | Rp 770.000 / 1.000 pcs |
| Sirup Gula Aren | ml | 3.000 | 1.000 | 90 | 3 botol 1 L, minimum 1 botol; Rp 90.000 / L |
| Sirup Vanilla | ml | 3.000 | 1.000 | 70 | Rp 70.000 / L |
| Sirup Strawberry | ml | 3.000 | 1.000 | 90 | Rp 90.000 / L |
| Sirup Lagoon | ml | 3.000 | 1.000 | 95 | Rp 95.000 / L |
| Matcha Bubuk | gram | 1.000 | 250 | 145 | Rp 145.000 / kg; **stok perkiraan** |
| Bubuk Red Velvet | gram | 1.000 | 250 | 65 | Rp 65.000 / kg; **stok perkiraan** |
| Jeruk Nipis Soda | ml | 7.000 | 1.750 | 14 | 20 botol 350 ml, minimum 5 botol; Rp 5.000 / botol = Rp 14,29 / ml → 14 |

**Resep** (jumlah_bahan; Cup = Cup 14 oz + Tutup Strawless):

| Menu | Takaran | Susu magic |
|---|---|---|
| Americano | Biji Kopi 18 g, Cup 1 | — |
| Aren Latte | Biji Kopi 18 g, Susu UHT 34 ml, Creamer 8,08 g, SKM 11,05 g, Sirup Gula Aren 17 ml, Cup 1 | 85 ml |
| Vanilla Latte | Biji Kopi 18 g, Susu UHT 34 ml, Creamer 8,08 g, SKM 11,05 g, Sirup Vanilla 17 ml, Cup 1 | 85 ml |
| Pinky Latte | Biji Kopi 18 g, Susu UHT 34 ml, Creamer 8,08 g, SKM 11,05 g, Sirup Strawberry 17 ml, Cup 1 | 85 ml |
| Matcha Latte | Matcha Bubuk 35 g, Susu UHT 36 ml, Creamer 8,55 g, SKM 11,70 g, Cup 1 | 90 ml |
| Red Velvet | Bubuk Red Velvet 35 g, Susu UHT 16 ml, Creamer 3,80 g, SKM 5,20 g, Cup 1 | 40 ml |
| Bomberry | Biji Kopi 18 g, Jeruk Nipis Soda 60 ml, Sirup Strawberry 17 ml, Cup 1 | — |
| Sp Pure | Sirup Strawberry 17 ml, Sirup Lagoon 17 ml, Jeruk Nipis Soda 60 ml, Cup 1 | — |

Seeder memakai `updateOrCreate`, sehingga aman dijalankan ulang. Namun menjalankan ulang
`BahanBakuSeeder` **mengembalikan stok ke nilai awal di atas**, jadi jangan dijalankan lagi
setelah sistem dipakai untuk transaksi.

---

## 4. Kebutuhan Fungsional per Fitur

### 4.1 SCP-001 Autentikasi Sistem — SPRINT 1
SRS 4.1 SCP-001 a–e, use case 4.3.1, keamanan 5.1.3.

1. Halaman login: input **username**, **password**, dan **pilihan role** (Kasir / Admin-Pemilik).
2. Verifikasi username + password + role terhadap tabel users (password hash). Role yang dipilih
   harus sama dengan role akun; jika tidak, dianggap login gagal.
3. Catat percobaan gagal per username; setelah **3 kali gagal berturut-turut**, login diblokir
   **5 menit**. Login berhasil mengosongkan hitungan gagal.
   (Rekomendasi teknis: `RateLimiter` Laravel dengan kunci username, maksimal 3, durasi 300 detik.)
4. Setelah berhasil: Admin → **Dashboard Admin** (`/admin/dashboard`), Kasir → **Dashboard Kasir**
   (`/kasir/dashboard`). Pada Sprint 1 kedua dashboard berisi sambutan, nama dan role pengguna,
   serta tautan ke menu yang tersedia. Isi ringkasan omzet dibuat di Sprint 3.
5. Logout: akhiri session, buat ulang token, kembali ke halaman login.
6. Semua halaman selain login wajib login; tamu diarahkan ke login. Kasir yang membuka halaman
   admin mendapat halaman **403** "Akses Ditolak".

### 4.2 SCP-003 Mengelola Data Menu — SPRINT 1
SRS 4.1 SCP-003 a–e, use case 4.3.3, keamanan 5.1.3 e.

1. **Daftar menu**: tabel berisi gambar (thumbnail), nama menu, kategori, harga (format Rp),
   status (badge Aktif/Hidden), dan aksi Ubah, Hapus. Tombol **Tambah Menu** di kanan atas.
   Tidak ada filter, pencarian, atau pagination (tidak ada di SRS).
2. **Tambah menu**: form Nama Menu, Kategori (dropdown), Harga, Gambar (upload), Status
   (Aktif/Hidden). Simpan → notifikasi "Menu berhasil ditambahkan".
3. **Ubah menu**: form terisi data lama; gambar boleh tidak diganti.
   Simpan → "Menu berhasil diupdate".
4. **Hapus menu**: klik Hapus → modal konfirmasi "Yakin ingin menghapus menu ini?".
   - Jika menu **belum pernah** ada di `detail_transaksi` → hapus (beserta file gambarnya) →
     "Menu berhasil dihapus".
   - Jika **sudah pernah** → status menu otomatis diubah ke Hidden (`ubahStatusHidden(id)` →
     `setStatus('Hidden')`), tampilkan: "Menu tidak dapat dihapus karena masih ada di riwayat
     transaksi. Status menu diubah menjadi 'Hidden'."
5. **Ubah status Hidden**: status dapat diubah melalui form Ubah. Menu Hidden tidak tampil di
   halaman POS (Sprint 2), tetapi tetap ada di daftar menu admin dan riwayat transaksi.

### 4.3 SCP-004 Bahan Baku & Resep — SPRINT 2 (selesai di S2-01)
SRS 4.1 SCP-004 a–f, use case 4.3.4, sequence 4.6.4.

1. **Daftar bahan baku** (`/admin/bahan-baku`): tabel Nama Bahan, Satuan, Stok, Stok Minimum,
   Harga Beli ("Rp X / satuan"), aksi Ubah dan Hapus. Bahan dengan stok ≤ stok minimum
   ditandai baris kuning dan badge "Menipis". Tombol "Mapping Resep" dan "Tambah Bahan Baku"
   di kanan atas. Tanpa filter, pencarian, atau pagination.
2. **Tambah/ubah bahan**: form berupa modal di halaman daftar (Nama Bahan, Satuan gram/ml/pcs,
   Stok Awal / Stok, Stok Minimum, Harga Beli per satuan). Restock dilakukan lewat Ubah.
   Simpan → "Data bahan baku berhasil disimpan"; jika stok ≤ stok minimum, ditambah toast
   peringatan "Stok [Nama Bahan] menipis, segera belanja!". Satuan boleh diubah.
3. **Hapus bahan**: konfirmasi "Yakin ingin menghapus bahan baku ini?". Jika bahan masih dipakai
   resep menu mana pun (Aktif atau Hidden) → ditolak dengan pesan berisi nama menu (6.3);
   jika tidak → "Bahan baku berhasil dihapus".
4. **Mapping Resep** (`/admin/resep`): bagian "Menu Belum Memiliki Resep"
   (`Menu::getMenuTanpaResep()`, menu Hidden ikut tampil dengan badge) dengan tombol
   "Buat Resep", dan bagian "Resep Tersimpan" (bahan + takaran + satuan) dengan Ubah dan Hapus.
5. **Simpan resep**: satu form per menu (`create(idMenu)`) berisi beberapa baris
   bahan baku + takaran; baris ditambah/dihapus dengan Alpine, dikirim sekali lewat
   "Simpan Resep". Disimpan dalam satu DB transaction → "Resep berhasil disimpan".
6. **Ubah resep**: form yang sama terisi resep tersimpan (`update(request, id_menu)`):
   takaran bahan lama diubah, bahan baru ditambah, bahan yang dibuang dihapus →
   "Resep berhasil diupdate".
7. **Hapus resep**: konfirmasi "Yakin ingin menghapus resep menu ini?" → semua baris resep
   menu dihapus (`destroy(id_menu)`) → "Resep berhasil dihapus"; menu kembali ke daftar
   tanpa resep.
8. Dipakai di S2-02: menu tanpa resep tampil "Habis" di POS; stok berkurang
   jumlah_bahan × jumlah item saat transaksi disimpan (divalidasi ulang di DB transaction);
   catatan item tidak mengubah takaran; batal transaksi tidak mengembalikan stok.

### 4.4 SCP-002 Transaksi Penjualan — SPRINT 2 (selesai di S2-02)
SRS 4.1 SCP-002 a–j, use case 4.3.2, sequence 4.6.2. Kasir dan Admin/Pemilik (`/transaksi`).
Tanpa diskon, tanpa tombol cetak.

1. **Halaman POS**: grid kartu menu Aktif (gambar, nama, harga) dan panel keranjang di kanan.
   Menu yang tidak bisa dibuat 1 porsi lagi dari stok (setelah isi keranjang) atau belum punya
   resep tampil redup dengan badge "Habis" dan tidak bisa diklik.
2. **Tambah pesanan**: klik kartu → modal Jumlah + Catatan (opsional) → `tambahKeKeranjang()`
   dengan validasi stok. Keranjang di session, satu baris per menu + catatan (catatan sama tanpa
   beda huruf besar/kecil dan spasi digabung). Batas 99 per baris; stok dihitung dari total semua
   baris menu yang sama.
3. **Ubah/hapus item**: tombol − / + (`ubahJumlah`); Hapus dan − saat jumlah 1 membuka konfirmasi
   "Hapus [Nama Menu] dari keranjang?". Menu yang menjadi Hidden dibuang otomatis dari keranjang.
4. **Bayar** (nonaktif jika keranjang kosong) → modal Pembayaran berisi ringkasan dan total.
   - **Tunai**: input Uang Diterima; pratinjau "Uang kurang Rp [X]" / "Uang Pas, tidak ada
     kembalian" / kembalian; tombol "Uang kembalian tidak tersedia" → peringatan + "Beralih ke
     QRIS" (tidak disimpan). "Proses Pembayaran" → `prosesTunai()` → `hitungKembalian()` →
     `simpanTransaksi()`.
   - **QRIS**: `prosesQRIS()` menandai menunggu konfirmasi → "Silakan scan QRIS di meja" +
     "Konfirmasi Pembayaran Diterima" → `konfirmasiQRIS()` → `simpanTransaksi()`.
   - **QRIS Midtrans Sandbox** (S3-07, permintaan dosen di luar SRS; hanya jika `MIDTRANS_AKTIF=true`
     dan `MIDTRANS_SERVER_KEY` terisi, deviasi PROGRESS No 103–114):
     `prosesQRIS()` membuat tagihan Midtrans (`MidtransQRIS::buatTagihan()`, total dari server, berlaku
     15 menit) → layar QR (gambar QR, Total Tagihan, "Berlaku sampai HH:mm WIB", status, "Salin Tautan
     QR", "Batal") → browser memanggil `cekStatusQRIS()` tiap 10 detik (20 detik setelah 3 kali gagal;
     berhenti saat tab tidak terlihat atau status final; hanya membaca) → lunas → `konfirmasiQRIS()`
     dikirim otomatis satu kali, server mengecek ulang status, order_id, dan nominal ke Midtrans →
     `simpanTransaksi()` → struk. Satu pembayaran hanya menjadi satu transaksi (kunci cache + penanda).
     Selama tagihan berjalan keranjang dan Tunai diblokir. Lunas tetapi stok habis → tidak disimpan,
     dicatat di log, tombol "Coba Simpan Lagi". Batal: sudah lunas → disimpan; menunggu → dibatalkan di
     Midtrans. Tanpa webhook dan tanpa migration (`order_id` hanya di session). QR sandbox tidak boleh
     dibayar dengan aplikasi asli (risiko, PROGRESS No 114).
   - **Batal** → `batalkanPembayaran()`: kembali ke POS, keranjang tetap.
5. **simpanTransaksi()** dalam satu DB transaction: kunci baris bahan baku, validasi ulang stok,
   simpan `transaksi` dan satu baris `detail_transaksi` per baris keranjang (harga dari DB, dengan
   catatan), lalu `kurangiStok(idTransaksi)`. Gagal → rollback, keranjang tetap.
6. **Struk** (`/transaksi/{id}/struk`): "Spera Coffee", "Tambak Boyo, Condong Catur", "#" + id,
   tanggal-jam, nama kasir, item (jumlah × harga, catatan, subtotal), total, metode; struk Tunai
   terakhir + uang diterima dan kembalian (dari session, tidak disimpan di DB). Tombol
   "Transaksi Baru". Struk lama bisa dibuka Kasir dan Admin lewat URL.

### 4.5 SCP-005 Laporan & Keuangan — SPRINT 3 (selesai di S3-01 s.d. S3-03)
SRS 4.1 SCP-005 a–f, use case 4.3.5. Tutup kasir (selisih, anomali > 10%), pengeluaran
operasional, dashboard (omzet hari ini, jumlah transaksi, menu terlaris), laporan laba rugi
harian/mingguan/bulanan (Omzet − HPP − Biaya Operasional), ekspor PDF.

**Tutup Kasir (selesai di S3-01, `/admin/tutup-kasir`, hanya Admin)** — SCP-005 a–b, sequence 4.6.5.
1. **Total Tunai Seharusnya** = jumlah transaksi Tunai hari ini (`Transaksi::getTotalTunai(tanggal)`),
   tanpa modal awal laci; QRIS tidak dihitung.
2. **Form**: input Uang Fisik (prefix "Rp") dan Keterangan. Pratinjau selisih (Alpine):
   "Lebih Rp X" / "Kurang Rp X" / "Pas, tidak ada selisih". Selisih > 10% → kotak merah dan
   keterangan wajib.
3. **Simpan** (`simpan(request)`): validasi uang fisik → total kas dan selisih dihitung ulang di
   server (nilai dari form diabaikan) → `cekSelisihBesar()` → validasi keterangan →
   `catatAnomali()` jika > 10% → `TutupKasir::simpan()` → "Tutup kasir berhasil disimpan".
4. **Anomali**: `abs(selisih) × 10 > total_kas` (tepat 10% bukan anomali; total kas 0 dengan
   selisih ≠ 0 anomali). Dicatat `Log::warning` di `storage/logs/laravel.log` (produksi
   `LOG_LEVEL=warning`) dan ditandai badge "Anomali" lewat `TutupKasir::isAnomali()`.
   ERD tidak berubah.
5. **Satu tutup kasir per tanggal**: simpan kedua ditolak "Tutup kasir hari ini sudah dilakukan";
   halaman menampilkan data tersimpan tanpa form.

**Pengeluaran Operasional (selesai di S3-02, `/admin/pengeluaran/create`, hanya Admin)** — SCP-005 c.
1. **Form**: Kategori (Es Batu, Listrik, Gas, Kemasan, Lain-lain; tanpa pilihan bawaan), Tanggal
   (otomatis hari ini, tidak boleh melebihi hari ini WIB), Nominal (kolom `jumlah`, prefix "Rp"),
   Keterangan (opsional, maks 255 karakter).
2. **Simpan** (`store(request)`): `validasiInput()` → valid: `simpan()` dengan `id_user` pengguna
   login → "Pengeluaran berhasil dicatat", form kosong lagi; tidak valid: kembali ke form dengan
   pesan dan isian lama.
3. Tanpa daftar, ubah, atau hapus pengeluaran (sesuai class diagram). Salah input dikoreksi
   pemilik lewat phpMyAdmin. Data pengeluaran dipakai laporan laba rugi (S3-03).

**Dashboard dan Laporan Laba Rugi (selesai di S3-03, hanya Admin)** — SCP-005 d–f, sequence 4.6.5.
Rincian deviasi di PROGRESS No 88–97.
1. **Dashboard** (`/admin/dashboard`, `LaporanController::dashboard()`): omzet hari ini, jumlah
   transaksi hari ini, dan 5 menu terlaris hari ini menurut jumlah porsi (seri → nama menu A–Z;
   menu Hidden yang terjual ikut dihitung). Tanpa transaksi: angka 0 + "Belum ada data transaksi
   untuk periode ini". Tanpa grafik.
2. **Periode** (`/admin/laporan/laba-rugi/{periode}?tanggal=Y-m-d`): Harian = tanggal acuan;
   Mingguan = Senin–Minggu yang memuat tanggal acuan; Bulanan = tanggal 1 s.d. akhir bulan.
   Tanggal acuan kosong = hari ini; periode tidak dikenal = harian. Model dan function `hitung*`
   menerima `CarbonPeriod` (tanggal awal–akhir).
3. **Rumus**: Laba Bersih = Omzet − HPP − Biaya Operasional (boleh minus, tampil "−Rp X" merah).
   Omzet = Σ `transaksi.total`; Biaya Operasional = Σ `pengeluaran_operasional.jumlah`.
4. **HPP** = Σ jumlah terjual × `resep.jumlah_bahan` × `bahan_baku.harga_beli`, memakai resep dan
   harga beli **saat ini** (laporan lama ikut berubah jika harga atau resep berubah). Dihitung dalam
   seperseratus rupiah lalu dibulatkan **sekali** ke rupiah (,50 ke atas). Contoh: 1 Aren Latte =
   6.399,45 → 6.399. Menu terjual tanpa resep → HPP 0 + peringatan.
5. **Periode tanpa transaksi**: pesan "Belum ada data transaksi untuk periode ini", laporan tetap
   tampil (biaya operasional, laba minus, rincian pengeluaran).
6. **Ekspor PDF** (`/admin/laporan/laba-rugi/{periode}/pdf?tanggal=`, `eksporPDF(periode)`): memakai
   `dataLaporan()` yang sama dengan layar, sehingga angka, pesan, dan peringatan selalu sama. Paket
   `barryvdh/laravel-dompdf` ^3.1, font Helvetica, teks ASCII, tanpa folder `storage/fonts`.

---

## 5. Class Diagram (SRS 4.5.2.1, 4.5.2.3, dan 4.5.2.4) — nama yang harus diikuti

Ditulis persis seperti class diagram SRS. Tanda `+` public, `-` private.

### 5.1 Autentikasi Sistem (SRS 4.5.2.1)
| Class | Stereotype / file | Atribut | Function |
|---|---|---|---|
| LoginView | «view» `auth/login.blade.php` | inputUsername: string, inputPassword: string, pilihanRole: string | + tampilkanFormLogin(), + sesuaikanFormByRole(role), + submitLogin(), + tampilkanPesanError(pesan) |
| AuthController | «controller» | maxPercobaan: int = 3, durasiBlokir: int = 5 (menit) | + showLogin(), + login(request), + logout(), - validasiKredensial(username, password): bool, - cekBlokirLogin(username): bool, - catatPercobaanGagal(username), - arahkanByRole(role) |
| User | «model» tabel `users` | id_user: int, nama: string, username: string, password: string (hash), role: string | + cariByUsername(username): User, + verifikasiPassword(password): bool, + getRole(): string |
| DashboardKasirView | «view» `dashboard/kasir.blade.php` | — | + tampilkanDashboardKasir() |
| DashboardAdminView | «view» `dashboard/admin.blade.php` | — | + tampilkanDashboardAdmin() |

Relasi: LoginView 1–1 AuthController (kirim kredensial); AuthController 1–0..* User (validasi);
AuthController «redirect» DashboardKasirView (role Kasir) dan DashboardAdminView (role Admin).

### 5.2 Mengelola Data Menu (SRS 4.5.2.3)
| Class | Stereotype / file | Atribut | Function |
|---|---|---|---|
| DaftarMenuView | «view» `menu/index.blade.php` | daftarMenu: array | + tampilkanDaftarMenu(), + tampilkanKonfirmasiHapus(), + tampilkanNotifikasi(pesan) |
| FormMenuView | «view» `menu/form.blade.php` | inputNamaMenu: string, inputKategori: int, inputHarga: float, inputGambar: file, inputStatus: string | + tampilkanFormTambah(), + tampilkanFormEdit(menu), + tampilkanPesanError(pesan) |
| MenuController | «controller» | — | + index(), + create(), + store(request), + edit(id), + update(request, id), + destroy(id), - validasiInput(request): bool, - cekRiwayatTransaksi(id): bool, - ubahStatusHidden(id) |
| Menu | «model» tabel `menu` | id_menu: int, nama_menu: string, harga: float, gambar: string, status: string, id_kategori: int | + getAll(): array, + getMenuAktif(): array, + getMenuTanpaResep(): array, + cariById(id): Menu, + simpan(), + ubah(), + hapus(), + setStatus(status) |
| KategoriMenu | «model» tabel `kategori_menu` | id_kategori: int, nama_kategori: string | + getAll(): array |
| DetailTransaksi | «model» tabel `detail_transaksi` | id_detail: int, id_transaksi: int, id_menu: int, jumlah: int, harga: float, subtotal: float, catatan: string | + cekMenuDipakai(idMenu): bool |

Relasi: DaftarMenuView 1–1 MenuController; FormMenuView 1–1 MenuController;
MenuController 1–0..* Menu (kelola); MenuController «use» KategoriMenu;
MenuController «use» DetailTransaksi (cek riwayat); KategoriMenu 1–0..* Menu (mengelompokkan);
Menu 1–0..* DetailTransaksi (tercatat dalam).

### 5.3 Catatan implementasi
- Jadwal pembuatan: relasi Eloquent (S1-02); function User (S1-04); function Menu,
  KategoriMenu, DetailTransaksi (S1-05); Menu::getMenuTanpaResep() (S2-01, butuh resep).
- Relasi Eloquent `kategori()`, `menu()`, `detailTransaksi()` adalah wujud garis asosiasi
  di class diagram, bukan function tambahan.
- Tipe float di class diagram diimplementasikan sebagai int (uang) dan decimal(10,2)
  (stok/takaran), sesuai SRS 6.1. Lihat deviasi PROGRESS.
- `validasiInput(request)` di Laravel praktis mengembalikan array data valid, bukan bool.
  Jika itu yang dipakai, catat sebagai deviasi di PROGRESS.
- Pengecekan role saat login tetap wajib (SCP-001 a, d) walaupun signature
  validasiKredensial(username, password) tidak memuat role; caranya ditentukan di rencana S1-04.

### 5.4 Mengelola Data Bahan Baku & Resep (SRS 4.5.2.4)
| Class | Stereotype / file | Atribut | Function |
|---|---|---|---|
| DaftarBahanBakuView | «view» `bahan-baku/index.blade.php` | daftarBahan: array | + tampilkanDaftar(), + tampilkanPeringatanMenipis(namaBahan), + tampilkanKonfirmasiHapus(), + tampilkanNotifikasi(pesan) |
| FormBahanBakuView | «view» `bahan-baku/form.blade.php` (modal) | inputNama, inputSatuan, inputStokAwal, inputStokMinimum, inputHargaBeli | + tampilkanForm(), + tampilkanPesanError(pesan) |
| MappingResepView | «view» `resep/index.blade.php` + `resep/form.blade.php` | pilihMenu: int, pilihBahan: int, inputTakaran: float | + tampilkanMenuTanpaResep(), + tampilkanFormResep(), + tampilkanPesanError(pesan) |
| BahanBakuController | «controller» | — | + index(), + store(request), + update(request, id), + destroy(id), - validasiInput(request): bool, - cekStokMinimum(bahan): bool, - cekPenggunaanDiResep(id): bool |
| ResepController | «controller» | — | + index(), + create(idMenu), + store(request), + update(request, id), + destroy(id), - validasiTakaran(takaran): bool |
| BahanBaku | «model» tabel `bahan_baku` | id_bahan_baku, nama_bahan, satuan, stok, stok_minimum, harga_beli | + getAll(): array, + simpan(), + ubah(), + hapus(), + isStokMenipis(): bool |
| Resep | «model» tabel `resep` | id_resep, id_menu, id_bahan_baku, jumlah_bahan | + simpan(), + ubah(), + hapus(), + getByMenu(idMenu), + getByBahan(idBahan) |
| Menu | «model» tabel `menu` | (lihat 5.2) | + getMenuTanpaResep(): array |

Relasi: ResepController «use» Menu (getMenuTanpaResep, cariById); BahanBakuController «use»
Resep (getByBahan); Menu 1–0..* Resep (memiliki); BahanBaku 1–0..* Resep (menggunakan).

Catatan implementasi (rincian di deviasi PROGRESS No 37–51):
- BahanBakuController tidak punya `create()`/`edit()` karena form berupa modal.
- Pada ResepController, `{id}` di `update` dan `destroy` adalah `id_menu`; `create(idMenu)`
  dipakai untuk form buat dan form ubah; `store()` diteruskan ke `update()` jika menu
  ternyata sudah punya resep.
- Helper privat tambahan `validasiInputResep(request): bool` memeriksa semua baris dan
  memanggil `validasiTakaran()` untuk setiap takaran.
- Tipe kembalian array diimplementasikan sebagai Collection Eloquent.

### 5.5 Mengelola Transaksi Penjualan (SRS 4.5.2.2)
| Class | Stereotype / file | Atribut | Function |
|---|---|---|---|
| POSView | «view» `transaksi/index.blade.php` (+ `transaksi/tambah.blade.php`) | daftarMenu: array, keranjang: array, totalHarga: float | + tampilkanGridMenu(), + tampilkanLabelHabis(idMenu), + tampilkanKeranjang(), + inputCatatan(catatan), + tampilkanRingkasan(), + tampilkanPesan(pesan) |
| PembayaranView | «view» `transaksi/pembayaran.blade.php` (modal) + `transaksi/struk.blade.php` | metodePembayaran: string, nominalDiterima: float, kembalian: float | + tampilkanFormTunai(), + tampilkanKembalian(), + tampilkanPeringatanKembalian(), + tampilkanInfoQRIS(), + tampilkanTombolKonfirmasi(), + tampilkanStruk(transaksi) |
| TransaksiController | «controller» | — | + index(), + tambahKeKeranjang(idMenu, catatan), + hapusDariKeranjang(idMenu), + hitungTotal(): float, + prosesTunai(nominal), + prosesQRIS(), + konfirmasiQRIS(), + batalkanPembayaran(), - hitungKembalian(nominal): float, - simpanTransaksi(): Transaksi |
| ValidasiStokController | «controller» | — | + validasiStok(idMenu, qty): bool, + kurangiStok(idTransaksi), - hitungKebutuhanBahan(idMenu, qty), - cekKetersediaan(idBahan, kebutuhan): bool |
| Transaksi | «model» tabel `transaksi` | id_transaksi, id_user, tanggal: datetime, total: float, metode_pembayaran: string | + simpan(), + cariById(id): Transaksi, + getDetail(): array |
| DetailTransaksi | «model» tabel `detail_transaksi` | (lihat 5.2) | + simpan(), + hitungSubtotal(): float |
| Menu | «model» | (lihat 5.2) | + getMenuAktif(): array, + cariById(id): Menu |
| Resep | «model» | (lihat 5.4) | + getByMenu(idMenu): array |
| BahanBaku | «model» | (lihat 5.4) | + cekStok(jumlah): bool, + kurangiStok(jumlah) |

Relasi: POSView 1–1 TransaksiController; PembayaranView 1–1 TransaksiController;
TransaksiController «include» ValidasiStokController; TransaksiController 1–0..* Transaksi;
Transaksi 1–1..* DetailTransaksi (memiliki, komposisi); DetailTransaksi 0..*–1 Menu (tercatat dalam);
ValidasiStokController «use» Resep; Menu 1–0..* Resep; Resep 0..*–1 BahanBaku (menggunakan).

Catatan implementasi (rincian di deviasi PROGRESS No 52–72):
- Route: `GET /transaksi` index; `POST /transaksi/keranjang/{idMenu}`; `PATCH`/`DELETE
  /transaksi/keranjang/{kunci}`; `POST /transaksi/tunai`, `/transaksi/qris`,
  `/transaksi/qris/konfirmasi`, `/transaksi/batal`; `GET /transaksi/{id}/struk`; S3-07: `GET /transaksi/qris/status`.
- `hapusDariKeranjang(kunci)` memakai kunci baris (menu + catatan); tambahan `ubahJumlah()`.
- `prosesTunai(Request)` membaca field `nominal`; `simpanTransaksi()` membaca metode dari session.
- Method tambahan `struk(id)` menampilkan `tampilkanStruk(transaksi)`.
- Helper privat tambahan: `validasiKeranjang()`, `tolakPembayaran()`, `rupiah()`, `buatKunci()`,
  `buangMenuTidakTersedia()`, `pesanStokGagal()`; `ValidasiStokController::getBahanKurang()`,
  `BahanBaku::keSeperseratus()`.
- Tipe float untuk uang diimplementasikan sebagai int; stok/takaran dihitung dalam seperseratus.

Tambahan S3-07 (permintaan dosen di luar SRS, rincian di deviasi PROGRESS No 103–114):

| Class | Stereotype / file | Atribut | Function |
|---|---|---|---|
| TransaksiController | «controller» (tambahan) | — | + cekStatusQRIS() (`GET /transaksi/qris/status`, JSON); `prosesQRIS()`, `konfirmasiQRIS()`, `batalkanPembayaran()` memakai Midtrans saat aktif |
| MidtransQRIS | «service» `app/Services/MidtransQRIS.php`, tanpa route | ALAMAT_SANDBOX, MASA_BERLAKU_MENIT = 15 | + aktif(): bool, + buatTagihan(orderId, total): ?array, + cekStatus(orderId): ?array, + batalkan(orderId): bool, + isLunas(status, orderId, total): bool, + bacaStatus(status, orderId, total): string, + getGalat(): ?string, + nominalSama(grossAmount, total): bool |
| PembayaranView | «view» `transaksi/qris-midtrans.blade.php` (+ komponen Alpine `qrisMidtrans` di `resources/js/app.js`) | — | + tampilkanQRMidtrans(), + tampilkanStatusPembayaran(), + salinTautanQR() |

Relasi tambahan: TransaksiController «use» MidtransQRIS; MidtransQRIS → Midtrans Core API Sandbox (sistem luar).
Pengaturan: `MIDTRANS_AKTIF` dan `MIDTRANS_SERVER_KEY` di `.env` (dibaca `config/services.php`); alamat sandbox
ditulis tetap di kode.

### 5.6 Mengelola Laporan & Keuangan — Tutup Kasir, Pengeluaran, Dashboard, dan Laporan (SRS 4.5.2.5)
| Class | Stereotype / file | Atribut | Function |
|---|---|---|---|
| TutupKasirView | «view» `tutup-kasir/index.blade.php` | uangFisik, keterangan | + tampilkanTotalTunaiIdeal(), + tampilkanSelisih(), + tampilkanPeringatanAnomali(), + tampilkanNotifikasi(pesan) |
| TutupKasirController | «controller» | — | + index(), + hitungTotalTunaiIdeal(), + hitungSelisih(uangFisik), + simpan(request), - cekSelisihBesar(selisih), - catatAnomali() |
| TutupKasir | «model» tabel `tutup_kasir` | id_tutup_kasir, id_user, tanggal, total_kas, uang_fisik, selisih, keterangan | + simpan(), + getByTanggal(tanggal) |
| Transaksi | «model» | (lihat 5.5) | + getTotalTunai(tanggal) |
| PengeluaranView | «view» `pengeluaran/create.blade.php` | inputKategori, inputNominal (kolom `jumlah`), inputKeterangan, inputTanggal | + tampilkanFormPengeluaran(), + tampilkanPesanError(pesan), + tampilkanNotifikasi(pesan) |
| PengeluaranController | «controller» | — | + create(), + store(request), - validasiInput(request): bool |
| PengeluaranOperasional | «model» tabel `pengeluaran_operasional` | id_pengeluaran, id_user, kategori, tanggal, jumlah, keterangan | + simpan(), + getByPeriode(periode), + getTotal(periode) |
| DashboardView | «view» `dashboard/admin.blade.php` (= DashboardAdminView) | omzetHariIni, jumlahTransaksi, menuTerlaris | + tampilkanRingkasan(), + tampilkanPesanKosong() |
| LaporanLabaRugiView | «view» `laporan/laba-rugi.blade.php` (+ `laporan/pdf.blade.php`) | periode | + pilihPeriode(), + tampilkanLaporan(), + tombolEksporPDF() |
| LaporanController | «controller» | — | + dashboard(), + labaRugi(periode), + eksporPDF(periode), - hitungOmzet(periode), - hitungHPP(periode), - hitungBiayaOperasional(periode), - hitungLabaBersih(periode) |
| Transaksi | «model» | (lihat 5.5) | + getByPeriode(periode) |
| DetailTransaksi | «model» | (lihat 5.2) | + hitungHPP(periode), + getMenuTerlaris(periode) |

Sequence 4.6.5: index() → hitungTotalTunaiIdeal() → Transaksi::getTotalTunai(tanggal) →
tampilkanTotalTunaiIdeal() → input uang fisik → hitungSelisih(uangFisik) → tampilkanSelisih() →
input keterangan + Simpan → simpan(request) → cekSelisihBesar(selisih) → [selisih > 10%:
catatAnomali() → tampilkanPeringatanAnomali()] → TutupKasir::simpan() → notifikasi.

Catatan implementasi (rincian di deviasi PROGRESS No 73–81):
- Route `GET`/`POST /admin/tutup-kasir` (`tutup-kasir.index`, `tutup-kasir.simpan`), role admin.
- `tampilkanSelisih()` dan `tampilkanPeringatanAnomali()` berupa pratinjau Alpine; server menghitung ulang.
- Atribut privat tambahan `$totalKas`, `$tutupKasir`; function tambahan `TutupKasir::isAnomali()`
  dan relasi `TutupKasir::user()`, `User::tutupKasir()`.
- `getByTanggal()` memakai `whereDate`; `getTotalTunai()` mengembalikan int.

Sequence 4.6.5 (pengeluaran): create() → tampilkanFormPengeluaran() → store(request) →
validasiInput() → [valid] simpan() → notifikasi "Pengeluaran berhasil dicatat" /
[tidak valid] tampilkanPesanError().

Catatan implementasi pengeluaran (rincian di deviasi PROGRESS No 82–87):
- Route `GET /admin/pengeluaran/create` (`pengeluaran.create`) dan `POST /admin/pengeluaran`
  (`pengeluaran.store`), role admin; tanpa index/edit/update/destroy.
- Konstanta `PengeluaranOperasional::KATEGORI`; atribut privat `$validator`; relasi `user()`
  dan `User::pengeluaranOperasional()`.
- `getByPeriode()` dan `getTotal()` dibuat di S3-03.

Sequence 4.6.5 (laporan): dashboard() → hitungOmzet → Transaksi::getByPeriode →
DetailTransaksi::getMenuTerlaris → tampilkanRingkasan() / angka 0 + tampilkanPesanKosong();
labaRugi(periode) → hitungOmzet → hitungHPP → hitungBiayaOperasional
(PengeluaranOperasional::getTotal) → hitungLabaBersih → tampilkanLaporan(); eksporPDF(periode) → file PDF.

Catatan implementasi laporan (rincian di deviasi PROGRESS No 88–97):
- Route `GET /admin/dashboard` (`admin.dashboard`), `GET /admin/laporan/laba-rugi/{periode?}`
  (`laporan.laba-rugi`), `GET /admin/laporan/laba-rugi/{periode}/pdf` (`laporan.ekspor-pdf`), role admin.
- Function tambahan: `DetailTransaksi::getMenuTerjualTanpaResep(periode)`; helper privat
  `buatPeriode()`, `dataLaporan()`, `jenisPeriode()`, `tanggalAcuan()`,
  `DetailTransaksi::terjualDalamPeriode()`, `PengeluaranOperasional::dalamPeriode()`;
  konstanta `LaporanController::PERIODE`; atribut privat `$transaksi`, `$omzet`, `$hpp`,
  `$biayaOperasional` (dipakai ulang `hitungLabaBersih()`).
- Pesan tanggal acuan memakai pesan pengeluaran: "Tanggal wajib diisi" (format salah) dan
  "Tanggal tidak boleh melebihi hari ini". Peringatan: "HPP [Nama Menu] dihitung 0 karena belum
  memiliki resep". Teks tambahan: "Tidak ada pengeluaran operasional pada periode ini", rumus +
  "HPP dihitung dari resep dan harga beli saat ini.", "Dicetak: dd/mm/yyyy HH:mm WIB" (PDF).

---

## 6. Ketentuan Data dan Validasi (SRS Bab 6) — pesan harus PERSIS

### 6.1 Autentikasi
| Input | Aturan | Pesan jika gagal |
|---|---|---|
| username, password | wajib diisi | "Username dan password wajib diisi" |
| role | wajib, `kasir` atau `admin` | "Role wajib dipilih" |
| kecocokan akun + role | harus cocok | "Username atau password salah" |
| percobaan gagal | maks 3 kali, blokir 5 menit | "Akun diblokir sementara, coba lagi dalam 5 menit" |
| session + role | wajib login, role sesuai | redirect login / halaman 403 |

Aturan pembuatan akun (berlaku di seeder): username huruf kecil + angka, 4–20 karakter, unik;
password minimal 8 karakter berisi huruf, angka, dan karakter khusus.

### 6.2 Data Menu
| Input | Aturan | Pesan jika gagal |
|---|---|---|
| nama_menu | wajib, maks 50 karakter, unik | wajib: "Nama menu wajib diisi"; unik: "Nama menu sudah digunakan"; panjang: "Nama menu maksimal 50 karakter" |
| id_kategori | wajib, ada di kategori_menu | "Kategori wajib dipilih" |
| harga | wajib, bilangan bulat > 0, maks 4.294.967.295 (batas kolom) | "Harga harus berupa angka positif" |
| gambar | wajib saat tambah, opsional saat ubah; jpg/jpeg/png; maks 2 MB | kosong saat tambah: "Gambar wajib diunggah"; format/ukuran: "Format gambar harus JPG/PNG maksimal 2 MB" |
| status | wajib, `Aktif` atau `Hidden` | "Status wajib dipilih" |
| hapus | cek riwayat transaksi | "Menu tidak dapat dihapus karena masih ada di riwayat transaksi. Status menu diubah menjadi 'Hidden'." |

Pesan sukses: "Menu berhasil ditambahkan", "Menu berhasil diupdate", "Menu berhasil dihapus".
Pesan "wajib diisi" untuk nama, kategori, dan status tidak tertulis di SRS; jika dipakai,
catat sebagai deviasi kecil (penambahan pesan).

### 6.3 Data Bahan Baku & Resep (SRS 6.1 d, 6.2 d)
| Input | Aturan | Pesan jika gagal |
|---|---|---|
| nama_bahan | wajib, maks 50 karakter, unik | wajib: "Nama bahan wajib diisi"; unik: "Nama bahan sudah digunakan"; panjang: "Nama bahan maksimal 50 karakter" |
| satuan | wajib, `gram`, `ml`, atau `pcs` | "Satuan wajib dipilih" |
| stok, stok_minimum | wajib, angka ≥ 0, maks 2 desimal, maks 99.999.999,99 (batas decimal(10,2)) | "Stok harus berupa angka positif" |
| harga_beli | wajib, bilangan bulat > 0 per satuan, maks 4.294.967.295 (batas kolom) | "Harga beli harus berupa angka positif" |
| hapus bahan | tidak dipakai di resep menu mana pun (Aktif atau Hidden) | "Bahan baku tidak dapat dihapus karena masih digunakan pada resep [nama menu, dipisah koma]. Hapus resep terlebih dahulu." |
| resep (baris) | minimal satu baris | "Resep minimal berisi satu bahan baku" |
| id_bahan_baku | wajib, ada di tabel bahan_baku | "Bahan baku tidak ditemukan" |
| id_bahan_baku | tidak boleh dobel dalam satu resep | "Bahan baku sudah ada di resep menu ini" |
| jumlah_bahan (takaran) | wajib, angka > 0, maks 2 desimal, maks 99.999.999,99 | "Takaran harus berupa angka positif" |

Pesan sukses: "Data bahan baku berhasil disimpan", "Bahan baku berhasil dihapus",
"Resep berhasil disimpan", "Resep berhasil diupdate", "Resep berhasil dihapus".
Peringatan: "Stok [Nama Bahan] menipis, segera belanja!" (stok ≤ stok minimum, setelah simpan).
Konfirmasi hapus: "Yakin ingin menghapus bahan baku ini?", "Yakin ingin menghapus resep menu ini?".

### 6.4 Transaksi Penjualan (SRS 6.1 b, 6.2 b)
| Input / kondisi | Aturan | Pesan jika gagal |
|---|---|---|
| menu dipilih | status Aktif | menu Hidden di keranjang dibuang: "Menu [Nama Menu] tidak tersedia" (toast kuning) |
| stok (masuk keranjang, ubah jumlah, bayar, simpan) | stok bahan cukup untuk total keranjang | "Stok [Nama Bahan] tidak mencukupi"; menu tanpa resep: "Menu [Nama Menu] belum memiliki resep" |
| jumlah | wajib, bilangan bulat 1–99 per baris keranjang | "Jumlah minimal 1", "Jumlah maksimal 99" |
| catatan | opsional, maks 100 karakter | "Catatan maksimal 100 karakter" |
| keranjang saat bayar | tidak boleh kosong | "Keranjang masih kosong" |
| metode pembayaran | `Tunai` atau `QRIS`; konfirmasi QRIS hanya setelah QRIS dipilih | "Metode pembayaran wajib dipilih" |
| nominal (Tunai) | wajib, bilangan bulat 0–4.294.967.295 | "Nominal uang harus berupa angka" |
| nominal (Tunai) | tidak kurang dari total | "Uang kurang Rp [X]" (X = total − nominal) |

Informasi: "Uang Pas, tidak ada kembalian", "Uang kembalian tidak tersedia", "Silakan scan QRIS di meja".
Pesan sukses: "Transaksi berhasil disimpan". Konfirmasi hapus item: "Hapus [Nama Menu] dari keranjang?".

**QRIS Midtrans Sandbox (S3-07, permintaan dosen di luar SRS)**

| Kondisi | Aturan | Pesan |
|---|---|---|
| membuat tagihan | Midtrans merespons | "Midtrans tidak merespons, coba lagi atau gunakan Tunai" |
| key ditolak Midtrans (401) | tidak kembali diam-diam ke manual | "Server Key Midtrans ditolak, periksa pengaturan MIDTRANS_SERVER_KEY" |
| cek status | Midtrans merespons | "Gagal mengecek status, mencoba lagi…" |
| konfirmasi | status `settlement` | "Pembayaran QRIS belum diterima" |
| QR habis | Midtrans menyatakan `expire` | "QR kedaluwarsa, silakan pilih QRIS lagi" |
| dibatalkan (Batal, `cancel`/`deny`/`failure`) | — | "Pembayaran QRIS dibatalkan" |
| order_id, payment_type, nominal, atau keranjang berbeda | harus sama dengan tagihan | "Pembayaran QRIS tidak sesuai dengan keranjang" |
| lunas tetapi stok kurang | stok tidak boleh minus | "Pembayaran sudah diterima, tetapi stok [Nama Bahan] tidak mencukupi. Tambah stok lalu coba simpan lagi" |
| lunas tetapi menu berubah | — | "Pembayaran sudah diterima, tetapi transaksi gagal disimpan. Periksa menu di keranjang lalu coba simpan lagi" |
| batal saat Midtrans tidak merespons | tagihan tetap | "Midtrans tidak merespons, pembayaran QRIS belum dibatalkan. Coba lagi" |
| tagihan tidak ditemukan (404) | tagihan dilepas, keranjang tetap | "Tagihan QRIS tidak ditemukan di Midtrans, silakan pilih QRIS lagi" |
| batal > 5 menit setelah batas berlaku tanpa jawaban Midtrans | tagihan dilepas, keranjang tetap | "Tagihan QRIS dilepas tanpa jawaban Midtrans. Cek order di dashboard Midtrans" |
| ubah keranjang / bayar Tunai saat tagihan berjalan | ditolak | "Selesaikan atau batalkan pembayaran QRIS terlebih dahulu" |

Informasi layar QR: "Total Tagihan", "Berlaku sampai HH:mm WIB", "Menunggu pembayaran…", "Pembayaran diterima,
menyimpan transaksi…", "Gambar QR gagal dimuat", "Salin tautan QR secara manual", toast "Tautan QR disalin".

### 6.5 Tutup Kasir (SRS 6.1 e.1–2, 6.2 e.1–2)
| Input / kondisi | Aturan | Pesan jika gagal |
|---|---|---|
| uang_fisik | wajib | "Uang fisik wajib diisi" |
| uang_fisik | bilangan bulat 0–2.147.483.647 (batas kolom `selisih`, S3-06) | "Uang fisik harus berupa angka" |
| keterangan | wajib jika selisih > 10% total kas | "Keterangan wajib diisi karena selisih lebih dari 10%" |
| keterangan | opsional jika selisih ≤ 10%, maks 16.000 karakter | "Keterangan maksimal 16.000 karakter" |
| tanggal | satu tutup kasir per tanggal | "Tutup kasir hari ini sudah dilakukan" (toast kuning) |

Pesan sukses: "Tutup kasir berhasil disimpan".

### 6.6 Pengeluaran Operasional (SRS 6.1 e.3–4, 6.2 e.3)
| Input | Aturan | Pesan jika gagal |
|---|---|---|
| kategori | wajib, `Es Batu`, `Listrik`, `Gas`, `Kemasan`, atau `Lain-lain` | "Kategori wajib dipilih" |
| jumlah (Nominal) | wajib, bilangan bulat 1–4.294.967.295 | "Nominal harus berupa angka positif" |
| tanggal | wajib, format Y-m-d dan tanggal yang ada (bukan 31/02) | "Tanggal wajib diisi" |
| tanggal | tidak melebihi hari ini (WIB) | "Tanggal tidak boleh melebihi hari ini" |
| keterangan | opsional, maks 255 karakter | "Keterangan maksimal 255 karakter" |

Pesan sukses: "Pengeluaran berhasil dicatat".

---

## 7. Kebutuhan Non-Fungsional yang Berlaku di Sprint 1

- Halaman login dan dashboard termuat ≤ 1,5 detik; perpindahan menu ≤ 1,5 detik.
- Menu utama di sisi kiri, area kerja di kanan.
- Tombol Hapus merah dan selalu didahului konfirmasi.
- Pesan error/sukses berupa toast di **pojok kanan atas**.
- Semua input divalidasi di server.

## 8. Pertanyaan Terbuka (dijawab sebelum sprint terkait)

| No | Pertanyaan | Sprint |
|---|---|---|
| 1 | Data asli bahan baku, satuan, harga beli, dan takaran resep setiap menu — **Terjawab (2026-12-16):** data asli dari pemilik, dipakai di `BahanBakuSeeder` dan `ResepSeeder` (3.11) | 2 |
| 2 | ERD transaksi tidak punya kolom uang diterima; struk menampilkan kembalian dari data session setelah simpan, atau kolom ditambah (SRS disesuaikan)? — **Terjawab (2026-12-16):** tidak disimpan di DB; uang diterima dan kembalian disimpan di session untuk struk terakhir, ERD tetap | 2 |
| 3 | Cara menghitung HPP: harga_beli dianggap per satuan (per gram/ml/pcs)? — **Terjawab (2026-12-16):** ya, harga_beli per satuan dan satuan stok = satuan takaran; HPP = Σ jumlah_bahan × harga_beli. **Pembulatan (2026-12-22, S3-03):** dihitung tepat dalam seperseratus rupiah, dibulatkan sekali di total periode ke rupiah terdekat (,50 ke atas); memakai resep dan harga beli saat ini | 3 |
| 4 | Menu "Cookies" (makanan) tidak masuk kategori Kopi/Non-Kopi, belum dimasukkan ke seeder | — |
