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
| Batasan | QRIS statis di meja (konfirmasi manual kasir), struk digital di layar, butuh internet |

## 2. Fitur dan Pembagian Sprint

| ID | Fitur | Pengguna | Sprint |
|---|---|---|---|
| SCP-001 | Autentikasi Sistem | Admin dan Kasir | **Sprint 1** |
| SCP-003 | Mengelola Data Menu | Admin | **Sprint 1** |
| — | Implementasi database lengkap (9 tabel ERD) | — | **Sprint 1** |
| SCP-004 | Mengelola Data Bahan Baku & Resep | Admin | Sprint 2 |
| SCP-002 | Mengelola Transaksi Penjualan | Kasir dan Admin | Sprint 2 |
| SCP-005 | Mengelola Laporan & Keuangan | Admin | Sprint 3 |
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
| Menu Kopi | Americano 15.000; Aren Latte 19.000; Vanilla Latte 19.000; Pinky Latte 19.000 |
| Menu Non-Kopi | Matcha Latte 20.000; Red Velvet 18.000; Bomberry 20.000; Sp Pure 22.000 |

Menu seeder tanpa gambar (kolom `gambar` null, tampilan memakai placeholder).
Data bahan baku dan resep diisi pada Sprint 2 (menunggu data asli dari pemilik).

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
   - Jika **sudah pernah** → tolak, tampilkan: "Menu tidak dapat dihapus karena masih ada di
     riwayat transaksi. Ubah status menjadi 'Hidden' saja."
5. **Ubah status Hidden**: status dapat diubah melalui form Ubah. Menu Hidden tidak tampil di
   halaman POS (Sprint 2), tetapi tetap ada di daftar menu admin dan riwayat transaksi.

### 4.3 SCP-004 Bahan Baku & Resep — Sprint 2 (JANGAN DIKERJAKAN DI SPRINT 1)
SRS 4.1 SCP-004 a–f, use case 4.3.4. Daftar bahan + stok, tambah/ubah bahan, peringatan stok
menipis (stok ≤ stok minimum), hapus bahan yang tidak dipakai resep, daftar menu tanpa resep,
simpan/ubah/hapus resep.

### 4.4 SCP-002 Transaksi Penjualan — Sprint 2 (JANGAN DIKERJAKAN DI SPRINT 1)
SRS 4.1 SCP-002 a–j, use case 4.3.2. Grid menu aktif, validasi stok berdasarkan resep + label
"Habis", keranjang + catatan, hapus item, total otomatis, bayar Tunai (uang diterima, kembalian,
"Uang Pas", "Uang kurang Rp [X]") atau QRIS (konfirmasi kasir), batal, simpan transaksi +
kurangi stok otomatis, struk digital. Tanpa diskon, tanpa tombol cetak.

### 4.5 SCP-005 Laporan & Keuangan — Sprint 3 (JANGAN DIKERJAKAN SEBELUM SPRINT 3)
SRS 4.1 SCP-005 a–f, use case 4.3.5. Tutup kasir (selisih, anomali > 10%), pengeluaran
operasional, dashboard (omzet hari ini, jumlah transaksi, menu terlaris), laporan laba rugi
harian/mingguan/bulanan (Omzet − HPP − Biaya Operasional), ekspor PDF.

---

## 5. Class Diagram (SRS 4.5.2) — nama yang harus diikuti

### 5.1 Autentikasi (Sprint 1)
| Class | Atribut | Function |
|---|---|---|
| LoginView (`auth/login.blade.php`) | inputUsername, inputPassword, pilihanRole | tampilkan form, tampilkan pesan error |
| AuthController | maxPercobaan = 3, durasiBlokir = 5 (menit) | showLogin(), login(request), logout(), validasiKredensial(username, password, role): bool, cekBlokirLogin(username): bool, catatPercobaanGagal(username), arahkanByRole(role) |
| User (model) | id_user, nama, username, password, role | |

### 5.2 Data Menu (Sprint 1)
| Class | Atribut | Function |
|---|---|---|
| DaftarMenuView (`menu/index.blade.php`) | daftarMenu | tampilkan daftar, konfirmasi hapus, notifikasi |
| FormMenuView (`menu/form.blade.php`) | inputNamaMenu, inputKategori, inputHarga, inputGambar, inputStatus | form tambah, form edit, pesan error |
| MenuController | — | index(), create(), store(request), edit(id), update(request, id), destroy(id), validasiInput(request), cekRiwayatTransaksi(id): bool, ubahStatusHidden(id) |
| Menu (model) | id_menu, nama_menu, harga, gambar, status, id_kategori | relasi kategori(), detailTransaksi(); scope menu aktif |
| KategoriMenu (model) | id_kategori, nama_kategori | relasi menu() |
| DetailTransaksi (model) | id_detail, id_transaksi, id_menu, jumlah, harga, subtotal, catatan | cekMenuDipakai(idMenu): bool |

Catatan: `validasiInput(request)` di Laravel praktis mengembalikan array data valid, bukan bool.
Jika itu yang dipakai, catat sebagai deviasi di PROGRESS.

---

## 6. Ketentuan Data dan Validasi (SRS Bab 6) — pesan harus PERSIS

### 6.1 Autentikasi
| Input | Aturan | Pesan jika gagal |
|---|---|---|
| username, password | wajib diisi | "Username dan password wajib diisi" |
| role | wajib, `kasir` atau `admin` | "Username dan password wajib diisi" (form tidak lengkap) |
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
| harga | wajib, bilangan bulat > 0 | "Harga harus berupa angka positif" |
| gambar | wajib saat tambah, opsional saat ubah; jpg/jpeg/png; maks 2 MB | "Format gambar harus JPG/PNG maksimal 2 MB" |
| status | wajib, `Aktif` atau `Hidden` | "Status wajib dipilih" |
| hapus | cek riwayat transaksi | "Menu tidak dapat dihapus karena masih ada di riwayat transaksi. Ubah status menjadi 'Hidden' saja." |

Pesan sukses: "Menu berhasil ditambahkan", "Menu berhasil diupdate", "Menu berhasil dihapus".
Pesan "wajib diisi" untuk nama, kategori, dan status tidak tertulis di SRS; jika dipakai,
catat sebagai deviasi kecil (penambahan pesan).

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
| 1 | Data asli bahan baku, satuan, harga beli, dan takaran resep setiap menu | 2 |
| 2 | ERD transaksi tidak punya kolom uang diterima; struk menampilkan kembalian dari data session setelah simpan, atau kolom ditambah (SRS disesuaikan)? | 2 |
| 3 | Cara menghitung HPP: harga_beli dianggap per satuan (per gram/ml/pcs)? | 3 |
| 4 | Menu "Cookies" (makanan) tidak masuk kategori Kopi/Non-Kopi, belum dimasukkan ke seeder | — |
