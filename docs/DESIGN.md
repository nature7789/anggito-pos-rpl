# DESIGN.md — Panduan Tampilan Spera POS

Gaya: **modern, bersih, hangat**. Kartu putih di atas latar krem, sudut membulat, bayangan
halus, banyak ruang kosong, dan satu warna utama ungu-indigo untuk aksi penting. Referensi
gaya: dashboard SaaS modern dan aplikasi kasir kafe (sidebar ramping, kartu menu bergambar,
panel keranjang di kanan).

---

## 1. Warna

### 1.1 Tiga warna brand
| Token | Hex | Dipakai untuk |
|---|---|---|
| `primary` | **#6463B1** | Tombol utama (Simpan, Login, **Bayar**, **Tambah Pesanan**, Tambah Menu), menu aktif di sidebar, link, focus ring, panel brand di halaman login |
| `cream` | **#ECEED6** | Latar belakang seluruh halaman (area di belakang kartu) |
| `sage` | **#B0C59C** | Aksen positif: badge "Aktif", stok aman, toast sukses, ilustrasi/aksen dekoratif |

Aturan proporsi: **cream ±60%** (latar), **putih ±30%** (kartu dan sidebar), **primary ±8%**
(aksi), **sage ±2%** (aksen). Jangan membuat blok besar berwarna sage atau primary selain
panel brand di halaman login.

### 1.2 Warna turunan dan pendukung
| Token | Hex | Dipakai untuk |
|---|---|---|
| `primary-dark` | #4F4E96 | Hover/aktif tombol primary |
| `primary-soft` | #E7E6F5 | Latar item sidebar aktif, latar badge info, baris tabel saat hover |
| `sage-dark` | #4E6340 | Teks di atas latar sage (badge Aktif) |
| `sage-soft` | #E4ECDB | Latar toast sukses |
| `surface` | #FFFFFF | Kartu, sidebar, modal, tabel |
| `surface-alt` | #F6F7EC | Header tabel, latar input |
| `ink` | #23223F | Teks utama |
| `muted` | #6B6A85 | Teks sekunder, label |
| `line` | #DDDFC8 | Garis tepi kartu, input, tabel |
| `danger` | #D64545 | Tombol Hapus, pesan error, badge "Habis" (merah sesuai SRS) |
| `danger-soft` | #FBE4E4 | Latar toast error |
| `warning` | #C98A12 | Teks peringatan stok menipis |
| `warning-soft` | #FCF1D6 | Latar peringatan stok menipis |
| `hidden` | #8A8A9E | Badge "Hidden" (abu-abu): latar `hidden` 20%, teks `ink` (kontras WCAG AA) |

Kontras: teks putih di atas #6463B1 memiliki rasio ±5,3:1 (lolos WCAG AA). Teks di atas sage
selalu memakai `sage-dark`, jangan putih.

Catatan SRS: SRS 3.1 menyebut tombol "Bayar" dan "Tambah Pesanan" berwarna highlight "seperti
biru". #6463B1 adalah ungu kebiruan, sehingga dicatat sebagai penyesuaian kecil saat review.

### 1.3 Tailwind v4 (`resources/css/app.css`)
```css
@import 'tailwindcss';
@import '@fontsource-variable/plus-jakarta-sans';

@theme {
  --font-sans: 'Plus Jakarta Sans Variable', ui-sans-serif, system-ui, sans-serif;

  --color-primary: #6463B1;
  --color-primary-dark: #4F4E96;
  --color-primary-soft: #E7E6F5;
  --color-cream: #ECEED6;
  --color-sage: #B0C59C;
  --color-sage-dark: #4E6340;
  --color-sage-soft: #E4ECDB;
  --color-surface: #FFFFFF;
  --color-surface-alt: #F6F7EC;
  --color-ink: #23223F;
  --color-muted: #6B6A85;
  --color-line: #DDDFC8;
  --color-danger: #D64545;
  --color-danger-soft: #FBE4E4;
  --color-warning: #C98A12;
  --color-warning-soft: #FCF1D6;
  --color-hidden: #8A8A9E;

  --radius-card: 1rem;
  --shadow-card: 0 1px 2px rgb(35 34 63 / 0.04), 0 4px 16px rgb(35 34 63 / 0.06);
}
```

---

## 2. Tipografi

Font: **Plus Jakarta Sans** untuk semua teks. Angka harga memakai `tabular-nums`.

| Elemen | Ukuran / berat |
|---|---|
| Judul halaman | 24px, semibold, `ink` |
| Judul kartu | 16–18px, semibold |
| Teks isi | 14px, regular |
| Label form, header tabel | 13px, medium, `muted` |
| Harga pada kartu/struk | 16px, semibold, `ink` |
| Total besar (keranjang, struk) | 22–24px, bold |

Format uang: `Rp 15.000` (titik pemisah ribuan, tanpa desimal).

---

## 3. Tata Letak

### 3.1 Halaman setelah login (SRS 5.1.1 a: menu kiri, area kerja kanan)
```
┌──────────────┬──────────────────────────────────────────────┐
│ SIDEBAR      │ TOPBAR: Judul halaman          [chip pengguna]│
│ (putih,      ├──────────────────────────────────────────────┤
│  lebar 248px)│                                              │
│ Logo Spera   │   AREA KERJA (latar cream, padding 24–32px)   │
│ POS          │   berisi kartu-kartu putih                    │
│              │                                              │
│ • Dashboard  │                                              │
│ • Kelola Data│                                              │
│   Menu       │                                              │
│ ...          │                                              │
│ [Logout]     │                                              │
└──────────────┴──────────────────────────────────────────────┘
```
- Sidebar: latar putih, garis kanan `line`. Item menu: ikon Lucide + label, tinggi 44px,
  radius 12px. Item aktif: latar `primary-soft`, teks dan ikon `primary`, garis kiri 3px `primary`.
- Isi sidebar menyesuaikan role. Admin Sprint 1: Dashboard, Kelola Data Menu
  (istilah SRS 5.1.1 c dan use case 4.3.3).
  Kasir Sprint 1: Dashboard. (Menu lain ditambahkan pada sprint terkait, bukan sekarang.)
  Admin Sprint 2 (S2-01): + "Kelola Data Bahan Baku & Resep" (ikon `package`), aktif juga
  saat membuka halaman Mapping Resep.
  Sprint 2 (S2-02): Admin dan Kasir + "Transaksi Penjualan" (ikon `shopping-cart`, tepat di bawah
  Dashboard), aktif juga saat membuka struk. Kedua dashboard punya kartu tautan cepat ke POS.
  Admin Sprint 3 (S3-01): + "Tutup Kasir" (ikon `wallet`, di bawah Kelola Data Bahan Baku & Resep).
  Admin Sprint 3 (S3-02): + "Pengeluaran Operasional" (ikon `receipt`, di bawah Tutup Kasir).
  Admin Sprint 3 (S3-03): + "Laporan Laba Rugi" (ikon `file-text`, di bawah Pengeluaran Operasional).
- Bagian bawah sidebar: chip pengguna (avatar inisial dalam lingkaran `primary-soft`,
  nama, role) dan tombol Logout bergaya outline.
- Topbar: putih transparan, judul halaman di kiri, tanggal hari ini di kanan.
- Lebar minimum 1366px nyaman; pada tablet landscape sidebar menyempit menjadi ikon saja.

### 3.2 Halaman login
Dua kolom:
- **Kiri (45%)**: panel `primary` dengan logo dan nama **Spera POS**, subjudul
  "Street Coffee Tambak Boyo", dan bentuk dekoratif lingkaran/blob `sage` dan `cream`
  semi-transparan. Teks putih.
- **Kanan (55%)**: latar `cream`, kartu putih di tengah (lebar 420px) berisi judul
  "Masuk ke Spera POS", label "Role" dengan pilihan role berupa **segmented control** dua
  tombol (Kasir / Admin/Pemilik, istilah SRS 4.1 a; yang terpilih berwarna `primary`, belum
  ada yang terpilih saat halaman dibuka), input Username, input Password
  (dengan tombol tampil/sembunyi), tombol **Login** lebar penuh `primary`.
- Pesan error tampil sebagai toast pojok kanan atas, dan input yang salah diberi garis `danger`.

### 3.3 Dashboard (Sprint 1)
Kartu sambutan: "Selamat datang, [nama]" + role, dan kartu tautan cepat ke menu yang tersedia
untuk role tersebut. Jangan membuat angka omzet/grafik palsu; isi ringkasan dibuat di Sprint 3.
Dashboard Admin Sprint 2: kartu tautan cepat "Kelola Data Menu" (`coffee`) dan
"Kelola Data Bahan Baku & Resep" (`package`); kartu hanya tampil jika route-nya ada.
Dashboard Admin Sprint 3 (S3-03, DashboardView): di bawah kartu sambutan, judul "Ringkasan Hari Ini
(dd/mm/yyyy)" dan tiga kartu: "Omzet Hari Ini" (ikon `banknote`, 24px bold), "Jumlah Transaksi"
(ikon `shopping-cart`), dan "Menu Terlaris" (ikon `coffee`, daftar bernomor maks 5 menu + "X porsi").
Tanpa transaksi hari ini: angka 0, tanda "-" di kartu Menu Terlaris, dan kotak `surface-alt` bergaris
`line` (ikon `file-text`) "Belum ada data transaksi untuk periode ini". Tanpa grafik (use case 4.3.5).
Kartu tautan cepat tetap di bawahnya.

### 3.4 Kelola Data Menu (Sprint 1)
- Header: judul "Kelola Data Menu" + tombol `primary` "+ Tambah Menu" di kanan.
- Kartu putih berisi tabel: Gambar (thumbnail 48×48 radius 10px; placeholder ikon cangkir di
  latar `surface-alt` jika kosong), Nama Menu, Kategori, Harga (rata kanan), Status (badge),
  Aksi (tombol ikon Ubah `outline-primary`, Hapus `outline-danger`).
- Header tabel latar `surface-alt`, baris dipisah garis `line`, hover `primary-soft` 40%.
- Kondisi kosong: ikon, teks "Belum ada menu", dan tombol Tambah Menu.

### 3.5 Form Tambah/Ubah Menu
Kartu putih lebar maksimum 720px, dua kolom: kiri area upload gambar dengan label "Gambar"
(kotak putus-putus `line`, pratinjau gambar setelah dipilih, keterangan "JPG/PNG, maks 2 MB"),
kanan input Nama Menu, Kategori (select), Harga (prefix "Rp"), Status (segmented Aktif/Hidden,
"Aktif" terpilih saat form tambah dibuka).
Tombol kanan bawah: "Batal" (outline) dan "Simpan" (`primary`).
Pesan validasi tampil di bawah input terkait (teks `danger` 13px) dan toast error.

### 3.6 Transaksi Penjualan (S2-02)
- **Halaman POS**: grid kartu menu bergambar di kiri (2–4 kolom), panel keranjang putih menempel
  di kanan (lebar 360px) dengan total besar dan tombol **Bayar** `primary` lg lebar penuh
  (nonaktif jika keranjang kosong). Menu habis: kartu redup + grayscale + badge "Habis" `danger`,
  tidak bisa diklik. Kosong: ikon `coffee`, "Belum ada menu aktif".
- **Modal Tambah Pesanan**: nama dan harga menu, input Jumlah dan Catatan (opsional, placeholder
  "misal: kurang gula"), tombol "Batal" (outline) dan "Tambah Pesanan" (`primary`, ikon `plus`).
- **Baris keranjang**: nama menu, catatan miring `muted` ("Catatan: ..."), subtotal; tombol ikon
  − / + (`outline`), jumlah, "× harga", tombol ikon Hapus (`outline-danger`). Hapus dan − saat
  jumlah 1 membuka `x-modal` "Hapus dari Keranjang". Kosong: "Keranjang masih kosong".
- **Modal Pembayaran** (overlay tidak menutup modal; tutup lewat "Batal"): judul "Pembayaran",
  ringkasan item di kotak `surface-alt` + total besar; pilihan metode dua tombol besar "Tunai"
  (ikon `banknote`) dan "QRIS" (ikon `qr-code`), yang terpilih `primary-soft`/`primary`.
  - Tunai: input "Uang Diterima" (prefix "Rp"); pratinjau "Uang kurang Rp [X]" (`danger`),
    "Uang Pas, tidak ada kembalian" (`sage-dark`), atau "Kembalian" + nominal besar; tombol
    `ghost` "Uang kembalian tidak tersedia" → kotak peringatan `warning-soft` + tombol
    `outline-primary` "Beralih ke QRIS". Tombol "Batal" (outline) dan "Proses Pembayaran"
    (`primary` lg).
  - QRIS: kotak berisi ikon `qr-code`, "Silakan scan QRIS di meja"; tombol "Batal" dan
    "Konfirmasi Pembayaran Diterima" (`primary` lg).
  - QRIS Midtrans Sandbox (S3-07, permintaan dosen di luar SRS; hanya saat Midtrans aktif dan tagihan
    berjalan, partial `transaksi/qris-midtrans`) menggantikan kotak QRIS di atas, tanpa tombol konfirmasi
    manual. Urutan dari atas: kotak bergaris `line` radius 12px berisi gambar QR 224×224px, "Total
    Tagihan" + nominal 24px bold, "Berlaku sampai HH:mm WIB" (`muted`); kotak status `surface-alt`
    (`aria-live`): "Menunggu pembayaran…" dengan titik `primary` berdenyut, "Pembayaran diterima, menyimpan
    transaksi…" (`sage-dark`), pesan gagal/kedaluwarsa/batal (`danger`), "Gagal mengecek status, mencoba
    lagi…" (`muted`); tombol `outline` "Salin Tautan QR" (ikon `copy`, rata kiri), "Batal" (outline), dan
    "Coba Simpan Lagi" (`primary` lg, hanya saat lunas tetapi gagal disimpan). Tombol membungkus
    (`flex-wrap`) di tablet. Gambar QR gagal dimuat → kotak `surface-alt` 224×224px dengan ikon `qr-code`,
    "Gambar QR gagal dimuat", dan "Salin tautan QR untuk dibuka di QRIS Simulator." Clipboard ditolak
    browser → input teks baca-saja "Salin tautan QR secara manual". Toast "Tautan QR disalin" memakai gaya
    `x-toast` sukses, dibuat di partial karena dipicu dari browser. Tombol QRIS dan "Beralih ke QRIS"
    dinonaktifkan setelah diklik. Tidak ada kotak peringatan "Mode uji coba" (dihapus atas keputusan
    Ridho; risikonya dicatat di PROGRESS No 114). Saat Midtrans mati, tampilan QRIS sama seperti di atas.
- **Struk** (`/transaksi/{id}/struk`): kartu putih maks 448px di tengah, bagian dipisah garis
  putus-putus `line`: "Spera Coffee" + "Tambak Boyo, Condong Catur"; No. Transaksi "#id",
  Tanggal (dd/mm/yyyy HH:mm), Kasir; daftar item (nama, subtotal, "jumlah × harga", catatan);
  Total besar, Metode Pembayaran, dan untuk Tunai terakhir Uang Diterima + Kembalian.
  Di bawah kartu tombol `primary` lg "Transaksi Baru" (ikon `plus`). Tanpa tombol cetak.

### 3.7 Kelola Data Bahan Baku (S2-01)
- Header kanan: tombol `outline` "Mapping Resep" (ikon `book-open`) dan tombol `primary`
  "+ Tambah Bahan Baku".
- Kartu putih berisi tabel: Nama Bahan, Satuan, Stok (rata kanan), Stok Minimum, Harga Beli
  ("Rp X / satuan"), Aksi (tombol ikon Ubah `outline-primary`, Hapus `outline-danger`).
  Angka tanpa nol berlebih: 1000.00 → "1.000", 12.50 → "12,5".
- Stok menipis (stok ≤ stok minimum): baris latar `warning-soft` 60%, angka stok `warning`
  tebal, badge "Menipis". Peringatan toast hanya muncul setelah simpan.
- Kondisi kosong: ikon `package`, teks "Belum ada bahan baku", tombol Tambah Bahan Baku.
- **Form tambah/ubah berupa modal** (pola form-modal): kartu putih di atas overlay, judul
  "Tambah Bahan Baku" / "Ubah Bahan Baku", input Nama Bahan, Satuan (select), Stok Awal
  (saat ubah: "Stok") dengan akhiran satuan, Stok Minimum, Harga Beli per [satuan]
  (prefix "Rp"). Tombol "Batal" (outline) dan "Simpan" (`primary`). Jika validasi gagal,
  modal dibuka lagi dengan isian lama (`old()`) dan pesan di bawah input; Batal memuat ulang
  halaman agar pesan error hilang.

### 3.8 Mapping Resep (S2-01)
- Header kanan: tombol `outline` "Kembali ke Bahan Baku" (ikon `package`).
- Kartu "Menu Belum Memiliki Resep": daftar nama menu, kategori, badge status (Aktif/Hidden),
  tombol `outline-primary` "+ Buat Resep". Kosong: "Semua menu sudah memiliki resep".
- Kartu "Resep Tersimpan": tabel Menu (nama, kategori, badge status), Bahan Baku & Takaran
  (daftar "Nama bahan  18 gram"), Aksi Ubah/Hapus. Kosong: ikon `book-open`, "Belum ada resep".
- Form resep: kartu putih maks 720px; baris info menu (nama, kategori, badge); baris bahan
  berisi select bahan baku, input takaran dengan akhiran satuan otomatis, dan tombol teks
  "Hapus" `outline-danger` (nonaktif jika tinggal satu baris); tombol `ghost` "+ Tambah Bahan";
  kanan bawah "Batal" (outline) dan "Simpan Resep" (`primary`). Judul halaman
  "Buat Resep" / "Ubah Resep". Pesan error tampil di bawah baris yang salah.

### 3.9 Tutup Kasir (S3-01)
- Kolom tengah lebar maks 720px.
- **Belum ditutup**: kartu "Total Tunai Seharusnya" (nominal 24px bold, keterangan "Dari transaksi
  Tunai tanggal dd/mm/yyyy"); kartu form berisi input "Uang Fisik" (prefix "Rp"), pratinjau
  "Selisih" (20px bold): "Pas, tidak ada selisih" `sage-dark`, "Lebih Rp X" `ink`, "Kurang Rp X"
  `danger`. Selisih > 10%: kotak `danger-soft` bergaris `danger` dengan ikon `triangle-alert`
  dan label Keterangan berubah "(wajib)" merah. Textarea "Keterangan" bergaya `x-input`
  (latar `surface-alt`, garis `line`, radius 12px). Tombol kanan bawah "Simpan" (`primary`),
  nonaktif setelah diklik.
- **Sudah ditutup**: satu kartu "Tutup kasir hari ini sudah dilakukan" + tanggal dan nama admin,
  daftar Total Tunai Seharusnya, Uang Fisik, Selisih, Keterangan; jika anomali, badge "Anomali"
  (varian `habis`) dan kotak `danger-soft` "dicatat sebagai anomali untuk audit". Tanpa form.

### 3.10 Pengeluaran Operasional (S3-02)
- Satu kartu putih maks 720px di tengah, judul kartu "Catat Pengeluaran".
- Baris pertama dua kolom: Kategori (`x-select`, placeholder "Pilih kategori") dan Tanggal
  (input `date`, terisi hari ini, `max` hari ini). Di bawahnya Nominal (prefix "Rp") dan
  "Keterangan (opsional)" (placeholder "misal: beli es batu 2 karung", maks 255 karakter).
- Tombol kanan bawah "Simpan" (`primary`), nonaktif setelah diklik.
- Pesan validasi di bawah input terkait + toast error; isian lama tetap ada. Setelah simpan,
  form kosong lagi dan muncul toast sukses. Tanpa daftar pengeluaran.

### 3.11 Laporan Laba Rugi dan PDF (S3-03)
- Kolom tengah lebar maks 880px.
- **Kartu pilihan periode** (`pilihPeriode()`): segmented control tiga tautan Harian / Mingguan /
  Bulanan (yang aktif `primary`, lainnya `muted`) dan form GET berisi input "Tanggal" (`date`, `max`
  hari ini) + tombol `outline` "Tampilkan".
- **Kartu laporan** (`tampilkanLaporan()`): judul "Laporan Laba Rugi [Harian/Mingguan/Bulanan]" dan
  rentang tanggal (dd/mm/yyyy atau dd/mm/yyyy – dd/mm/yyyy); tombol `primary` "Ekspor PDF" (ikon
  `file-down`) di kanan (`tombolEksporPDF()`). Kotak pesan kosong sama dengan dashboard; peringatan
  menu tanpa resep berupa kotak `warning-soft` (ikon `triangle-alert`). Daftar Omzet, HPP, Biaya
  Operasional dipisah garis `line`; Laba Bersih 24px bold, `danger` dan diawali "−" jika minus.
  Di bawahnya teks 13px `muted` berisi rumus laba dan catatan HPP.
- **Kartu "Rincian Biaya Operasional"**: tabel Tanggal, Kategori, Keterangan ("-" jika kosong),
  Nominal (rata kanan); kosong: "Tidak ada pengeluaran operasional pada periode ini".
- **PDF** (A4): font bawaan Helvetica (Plus Jakarta Sans tidak didukung dompdf), teks hanya karakter
  ASCII ("-" untuk minus dan rentang, bukan "−" atau "–"). Isi: "Spera Coffee", "Tambak Boyo, Condong
  Catur", judul, "Periode: [nama] ([rentang])", pesan kosong / peringatan, ringkasan (laba minus
  merah), rincian pengeluaran, catatan rumus dan HPP, "Dicetak: dd/mm/yyyy HH:mm WIB".
  Nama file `laporan-laba-rugi-{periode}-{awal}[-sd-{akhir}].pdf`.

---

## 4. Komponen (buat sebagai Blade component di `resources/views/components/`)

| Komponen | Varian | Aturan |
|---|---|---|
| `x-button` | primary, outline, danger, ghost, outline-primary, outline-danger | tinggi 40px (lg 48px), radius 12px, semibold 14px, transisi 150ms, focus ring 3px `primary` 30%; ukuran `ikon` 40×40 untuk tombol hanya ikon (wajib `aria-label`) |
| `x-card` | default | `surface`, radius 16px, `shadow-card`, padding 24px |
| `x-badge` | aktif (sage/sage-dark), hidden (latar `hidden` 20% / teks `ink`), habis (danger-soft/danger), menipis (warning-soft/warning), info (primary-soft/primary) | radius penuh, 12px medium, padding 4×10px |
| `x-input`, `x-select` | default, error | tinggi 44px, radius 12px, latar `surface-alt`, garis `line`, focus garis `primary` |
| `x-toast` | sukses, error, peringatan | **pojok kanan atas**, lebar 360px, ikon + pesan, tutup otomatis 4 detik, bisa ditutup manual (Alpine.js). Dipicu dari session flash `success` / `error` / `warning` |
| `x-modal` | konfirmasi hapus | overlay `ink` 40%, kartu putih radius 20px, ikon peringatan `danger`, judul dan teks diatur lewat prop `judul`/`pesan` (default "Hapus Menu" / "Yakin ingin menghapus menu ini?"; juga "Hapus Bahan Baku" / "Yakin ingin menghapus bahan baku ini?" dan "Hapus Resep" / "Yakin ingin menghapus resep menu ini?", dan "Hapus dari Keranjang" / "Hapus [Nama Menu] dari keranjang?"), tombol "Batal" dan "Hapus" (danger). Pesan boleh dikirim lewat event `$dispatch('buka-modal-hapus', { action, pesan })` dan selalu ditampilkan dengan `x-text`. Tombol pembuka harus berada di dalam elemen ber-`x-data` |

## 5. Ikon (Lucide)
Dashboard `layout-dashboard`, Kelola Data Menu `coffee`, Logout `log-out`, Tambah `plus`,
Ubah `pencil`, Hapus `trash-2`, Sukses `circle-check`, Error `circle-x`, Peringatan
`triangle-alert`, Gambar kosong `image`, Tutup toast `x`, Tampilkan password `eye`,
Sembunyikan password `eye-off`, Kelola Data Bahan Baku & Resep `package`, Mapping Resep
`book-open`, Transaksi Penjualan / Keranjang `shopping-cart`, Kurangi jumlah `minus`,
Tunai `banknote`, QRIS `qr-code`, Tutup Kasir `wallet`, Pengeluaran Operasional `receipt`,
Laporan Laba Rugi / pesan data kosong `file-text`, Ekspor PDF `file-down`, Salin Tautan QR `copy` (S3-07). Ukuran 18–20px (ikon tutup toast 16px), stroke 1.75.
Ikon dipasang sekali saat halaman dimuat, sehingga elemen yang dibuat Alpine belakangan
(mis. baris baru di form resep) memakai tombol teks, bukan ikon.

## 6. Interaksi dan Aksesibilitas
- Semua tombol dan input punya focus ring yang terlihat.
- Tombol yang memproses form dinonaktifkan setelah diklik (mencegah kirim ganda).
- Teks tombol dan label dalam Bahasa Indonesia sesuai istilah SRS.
- Jangan memakai warna sebagai satu-satunya penanda status; badge selalu berisi teks.
- Semua direktif Alpine (`x-on`, `x-show`, `x-bind`, `x-model`) harus berada di dalam elemen
  ber-`x-data` (pelajaran temuan No 36).
- Baris dinamis (form resep): data baris disimpan di Alpine, pesan error validasi ikut disimpan
  di setiap baris agar tetap menempel saat baris lain dihapus.
