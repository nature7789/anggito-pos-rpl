<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\Transaksi;
use App\Services\MidtransQRIS;
use Carbon\Carbon;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Mengelola Transaksi Penjualan (SCP-002), sesuai class diagram SRS 4.5.2.2.
 *
 * Keranjang disimpan di session, satu baris per menu + catatan:
 *   [kunci => ['id_menu' => int, 'jumlah' => int, 'catatan' => ?string]]
 * Kunci = "{id_menu}-{8 karakter hash catatan}", jadi menu dengan catatan sama digabung
 * dan catatan berbeda menjadi baris terpisah. Nama dan harga menu selalu dibaca dari database.
 *
 * Session lain:
 *   metode_pembayaran : 'QRIS' setelah prosesQRIS() (menunggu konfirmasi kasir),
 *                       'Tunai' sesaat sebelum simpanTransaksi() di prosesTunai()
 *   struk_terakhir    : [id_transaksi, nominal_diterima, kembalian] untuk struk terakhir,
 *                       karena uang diterima dan kembalian tidak disimpan di database
 *   qris_midtrans     : tagihan Midtrans Sandbox yang sedang berjalan (S3-07):
 *                       [order_id, total, sidik (hash keranjang), url_qr, berlaku_sampai, gagal_simpan]
 *
 * Midtrans (S3-07) hanya dipakai jika MidtransQRIS::aktif(). Transaksi baru disimpan setelah lunas,
 * jadi tabel transaksi, laporan, dan tutup kasir tidak berubah. Satu pembayaran = satu transaksi:
 * konfirmasiQRIS() memakai Cache::lock per order_id dan penanda "qris-selesai:{order_id}".
 */
class TransaksiController extends Controller
{
    private const KUNCI_KERANJANG = 'keranjang';

    private const KUNCI_METODE = 'metode_pembayaran';

    private const KUNCI_STRUK = 'struk_terakhir';

    private const KUNCI_QRIS = 'qris_midtrans';

    private const PESAN_QRIS_BERJALAN = 'Selesaikan atau batalkan pembayaran QRIS terlebih dahulu';

    private const PESAN_QRIS_TIDAK_DITEMUKAN = 'Tagihan QRIS tidak ditemukan di Midtrans, silakan pilih QRIS lagi';

    // Batal boleh melepas tagihan tanpa jawaban Midtrans setelah batas berlaku QR + menit ini
    private const MENIT_LEPAS_PAKSA = 5;

    private const JUMLAH_MAKSIMAL = 99;

    // Batas kolom int unsigned
    private const NOMINAL_MAKSIMAL = 4294967295;

    public function __construct(
        private ValidasiStokController $validasiStok,
        private MidtransQRIS $midtrans,
    ) {
    }

    /**
     * Halaman POS (POSView): grid menu aktif + label "Habis", keranjang, dan total.
     */
    public function index(): View
    {
        $tagihan = $this->tagihanQRIS();

        // Selama tagihan QRIS berjalan keranjang tidak diubah, supaya tetap sama dengan yang ditagih
        if ($tagihan === null) {
            $this->buangMenuTidakTersedia();
        }

        $keranjang = self::ambilKeranjang();
        $daftarMenu = Menu::getMenuAktif();

        // Habis = satu porsi lagi tidak bisa dibuat dari stok yang tersisa setelah isi keranjang
        $menuHabis = $daftarMenu
            ->reject(fn (Menu $menu) => $this->validasiStok->validasiStok(
                $menu->id_menu,
                self::totalJumlahMenu($menu->id_menu) + 1,
            ))
            ->pluck('id_menu')
            ->all();

        $menuKeranjang = Menu::whereIn('id_menu', array_column($keranjang, 'id_menu'))->get()->keyBy('id_menu');
        $isiKeranjang = collect($keranjang)->map(fn (array $baris, string $kunci) => [
            'kunci' => $kunci,
            'menu' => $menuKeranjang[$baris['id_menu']],
            'jumlah' => $baris['jumlah'],
            'catatan' => $baris['catatan'],
            'subtotal' => $menuKeranjang[$baris['id_menu']]->harga * $baris['jumlah'],
        ])->values();

        return view('transaksi.index', [
            'daftarMenu' => $daftarMenu,
            'menuHabis' => $menuHabis,
            'keranjang' => $isiKeranjang,
            'totalHarga' => $this->hitungTotal(),
            'menungguQRIS' => ($tagihan !== null || session(self::KUNCI_METODE) === 'QRIS') && $keranjang !== [],
            // Midtrans aktif: tombol QRIS dinonaktifkan setelah diklik (cegah 2 tagihan)
            'midtransAktif' => $this->midtrans->aktif(),
            // Data layar QR Midtrans; null jika Midtrans mati atau tidak ada tagihan
            'tagihanQRIS' => $tagihan === null ? null : [
                'total' => $tagihan['total'],
                'url_qr' => $tagihan['url_qr'],
                'berlaku_sampai' => $this->batasBerlaku($tagihan)->format('H:i'),
                'gagal_simpan' => $tagihan['gagal_simpan'],
            ],
        ]);
    }

    /**
     * Menambahkan menu ke keranjang. Menu + catatan yang sama digabung (jumlah ditambah);
     * catatan berbeda menjadi baris baru.
     */
    public function tambahKeKeranjang(Request $request, string $idMenu): RedirectResponse
    {
        $this->tolakJikaQRISBerjalan();

        $menu = Menu::cariById($idMenu);

        if ($menu->status !== 'Aktif') {
            return redirect()->route('transaksi.index')
                ->with('error', "Menu {$menu->nama_menu} tidak tersedia");
        }

        $validator = Validator::make($request->all(), [
            'jumlah' => ['required', 'integer', 'min:1', 'max:'.self::JUMLAH_MAKSIMAL],
            'catatan' => ['nullable', 'string', 'max:100'],
        ], [
            'jumlah.required' => 'Jumlah minimal 1',
            'jumlah.integer' => 'Jumlah minimal 1',
            'jumlah.min' => 'Jumlah minimal 1',
            'jumlah.max' => 'Jumlah maksimal 99',
            'catatan.string' => 'Catatan maksimal 100 karakter',
            'catatan.max' => 'Catatan maksimal 100 karakter',
        ]);

        if ($validator->fails()) {
            return redirect()->route('transaksi.index')->withErrors($validator)->withInput();
        }

        $jumlah = (int) $request->input('jumlah');
        $catatan = trim((string) $request->input('catatan'));
        $kunci = $this->buatKunci($menu->id_menu, $catatan);

        $keranjang = self::ambilKeranjang();
        $barisLama = $keranjang[$kunci] ?? null;
        $jumlahBaris = ($barisLama['jumlah'] ?? 0) + $jumlah;

        // Batas 99 berlaku per baris keranjang (= per baris detail_transaksi)
        if ($jumlahBaris > self::JUMLAH_MAKSIMAL) {
            return redirect()->route('transaksi.index')
                ->withErrors(['jumlah' => 'Jumlah maksimal 99'])->withInput();
        }

        // Validasi stok sebelum masuk keranjang (SRS 6.2 b.1), dihitung dari total semua baris menu ini
        if (! $this->validasiStok->validasiStok($menu->id_menu, self::totalJumlahMenu($menu->id_menu) + $jumlah)) {
            return redirect()->route('transaksi.index')->with('error', $this->pesanStokGagal($menu));
        }

        $keranjang[$kunci] = [
            'id_menu' => $menu->id_menu,
            'jumlah' => $jumlahBaris,
            // Teks catatan yang ditampilkan adalah yang pertama diketik
            'catatan' => $barisLama['catatan'] ?? ($catatan !== '' ? $catatan : null),
        ];
        session()->put(self::KUNCI_KERANJANG, $keranjang);
        session()->forget(self::KUNCI_METODE);

        return redirect()->route('transaksi.index');
    }

    /**
     * Tombol + / − di baris keranjang. "tambah" menambah 1 (dengan validasi stok, maksimal 99);
     * "kurang" mengurangi 1 tetapi tidak pernah di bawah 1. Menghapus baris hanya lewat
     * hapusDariKeranjang(), yang selalu didahului konfirmasi.
     */
    public function ubahJumlah(Request $request, string $kunci): RedirectResponse
    {
        $this->tolakJikaQRISBerjalan();

        $keranjang = self::ambilKeranjang();
        abort_unless(isset($keranjang[$kunci]), 404);

        $aksi = $request->input('aksi');
        abort_unless(in_array($aksi, ['tambah', 'kurang'], true), 422);

        $baris = $keranjang[$kunci];

        if ($aksi === 'kurang') {
            if ($baris['jumlah'] > 1) {
                $keranjang[$kunci]['jumlah']--;
                session()->put(self::KUNCI_KERANJANG, $keranjang);
                session()->forget(self::KUNCI_METODE);
            }

            return redirect()->route('transaksi.index');
        }

        if ($baris['jumlah'] >= self::JUMLAH_MAKSIMAL) {
            return redirect()->route('transaksi.index')->with('error', 'Jumlah maksimal 99');
        }

        $menu = Menu::cariById($baris['id_menu']);
        if (! $this->validasiStok->validasiStok($menu->id_menu, self::totalJumlahMenu($menu->id_menu) + 1)) {
            return redirect()->route('transaksi.index')->with('error', $this->pesanStokGagal($menu));
        }

        $keranjang[$kunci]['jumlah']++;
        session()->put(self::KUNCI_KERANJANG, $keranjang);
        session()->forget(self::KUNCI_METODE);

        return redirect()->route('transaksi.index');
    }

    /**
     * Menghapus satu baris (menu + catatan) dari keranjang.
     */
    public function hapusDariKeranjang(string $kunci): RedirectResponse
    {
        $this->tolakJikaQRISBerjalan();

        $keranjang = self::ambilKeranjang();

        abort_unless(isset($keranjang[$kunci]), 404);

        unset($keranjang[$kunci]);
        session()->put(self::KUNCI_KERANJANG, $keranjang);
        session()->forget(self::KUNCI_METODE);

        return redirect()->route('transaksi.index');
    }

    /**
     * Pembayaran Tunai (sequence 4.6.2 langkah 22–23 dan 30–35): validasi nominal,
     * hitung kembalian, simpan transaksi, lalu tampilkan struk.
     * Parameter "nominal" dibaca dari request (field form "nominal").
     */
    public function prosesTunai(Request $request): RedirectResponse
    {
        // Tagihan QRIS yang masih berjalan bisa dibayar pelanggan, jadi Tunai menunggu sampai selesai/batal
        $this->tolakJikaQRISBerjalan();

        session()->forget(self::KUNCI_METODE);
        $this->validasiKeranjang();

        $validator = Validator::make($request->only('nominal'), [
            'nominal' => ['required', 'integer', 'min:0', 'max:'.self::NOMINAL_MAKSIMAL],
        ], [
            'nominal.*' => 'Nominal uang harus berupa angka',
        ]);

        if ($validator->fails()) {
            return redirect()->route('transaksi.index')->withErrors($validator)->withInput();
        }

        $nominal = (int) $request->input('nominal');
        $total = $this->hitungTotal();

        // SRS 6.2 b.4: nominal tunai tidak boleh kurang dari total harga
        if ($nominal < $total) {
            return redirect()->route('transaksi.index')
                ->withErrors(['nominal' => 'Uang kurang '.self::rupiah($total - $nominal)])
                ->withInput();
        }

        $kembalian = $this->hitungKembalian($nominal);

        session()->put(self::KUNCI_METODE, 'Tunai');
        $transaksi = $this->simpanTransaksi();

        session()->put(self::KUNCI_STRUK, [
            'id_transaksi' => $transaksi->id_transaksi,
            'nominal_diterima' => $nominal,
            'kembalian' => $kembalian,
        ]);

        return redirect()->route('transaksi.struk', $transaksi->id_transaksi)
            ->with('success', 'Transaksi berhasil disimpan');
    }

    /**
     * Memilih QRIS (sequence 4.6.2 langkah 25): cek keranjang dan stok, lalu tandai
     * "menunggu konfirmasi" di session. Halaman POS menampilkan info QRIS dan tombol konfirmasi.
     */
    public function prosesQRIS(): RedirectResponse
    {
        if (! $this->midtrans->aktif()) {
            $this->validasiKeranjang();

            session()->put(self::KUNCI_METODE, 'QRIS');

            return redirect()->route('transaksi.index');
        }

        // Midtrans (S3-07): klik berulang tidak membuat tagihan baru selama tagihan lama berjalan
        if ($this->tagihanQRIS() !== null) {
            return redirect()->route('transaksi.index');
        }

        $this->validasiKeranjang();

        // Nominal tagihan selalu dihitung server, bukan dari browser
        $total = $this->hitungTotal();
        $orderId = $this->buatOrderId();
        $berlakuSampai = now()->addMinutes(MidtransQRIS::MASA_BERLAKU_MENIT);

        $tagihan = $this->midtrans->buatTagihan($orderId, $total);
        if ($tagihan === null) {
            $this->tolakPembayaran($this->pesanGagalMidtrans('Midtrans tidak merespons, coba lagi atau gunakan Tunai'));
        }

        session()->put(self::KUNCI_QRIS, [
            'order_id' => $orderId,
            'total' => $total,
            'sidik' => $this->sidikKeranjang(),
            'url_qr' => $tagihan['url_qr'],
            'berlaku_sampai' => $berlakuSampai->toIso8601String(),
            'gagal_simpan' => null,
        ]);
        session()->put(self::KUNCI_METODE, 'QRIS');

        return redirect()->route('transaksi.index');
    }

    /**
     * Midtrans (S3-07): status tagihan QRIS untuk pengecekan berkala dari browser.
     * Tidak menyimpan transaksi; hanya menghapus tagihan dari session jika Midtrans sendiri
     * menyatakan kedaluwarsa atau batal. Jam server tidak dipakai untuk menyatakan kedaluwarsa.
     * Status: tidak_ada | menunggu | lunas | kedaluwarsa | batal | tidak_sesuai | gagal_simpan | galat
     */
    public function cekStatusQRIS(): JsonResponse
    {
        $tagihan = $this->tagihanQRIS();

        if ($tagihan === null) {
            return response()->json(['status' => 'tidak_ada']);
        }

        // Sudah lunas tetapi gagal disimpan: browser berhenti mengecek dan menampilkan "Coba Simpan Lagi"
        if ($tagihan['gagal_simpan'] !== null) {
            return response()->json(['status' => 'gagal_simpan', 'pesan' => $tagihan['gagal_simpan']]);
        }

        $status = $this->midtrans->cekStatus($tagihan['order_id']);

        if ($status === null && $this->lepasTagihanTidakDitemukan($tagihan)) {
            return response()->json(['status' => 'tidak_ditemukan', 'pesan' => self::PESAN_QRIS_TIDAK_DITEMUKAN]);
        }

        if ($status === null) {
            return response()->json([
                'status' => 'galat',
                'pesan' => $this->pesanGagalMidtrans('Gagal mengecek status, mencoba lagi…'),
            ]);
        }

        $hasil = $this->midtrans->bacaStatus($status, $tagihan['order_id'], $tagihan['total']);

        return response()->json(match ($hasil) {
            MidtransQRIS::KEDALUWARSA => $this->akhiriTagihan() + ['status' => $hasil, 'pesan' => 'QR kedaluwarsa, silakan pilih QRIS lagi'],
            MidtransQRIS::BATAL => $this->akhiriTagihan() + ['status' => $hasil, 'pesan' => 'Pembayaran QRIS dibatalkan'],
            MidtransQRIS::TIDAK_SESUAI => ['status' => $hasil, 'pesan' => 'Pembayaran QRIS tidak sesuai dengan keranjang'],
            default => ['status' => $hasil],
        });
    }

    /**
     * Tombol "Konfirmasi Pembayaran Diterima" (sequence 4.6.2 langkah 29–35).
     * Midtrans (S3-07): dikirim otomatis oleh browser saat status lunas, dan oleh tombol
     * "Coba Simpan Lagi". Server mengecek ulang ke Midtrans sebelum menyimpan.
     */
    public function konfirmasiQRIS(): RedirectResponse
    {
        if ($this->midtrans->aktif()) {
            return $this->konfirmasiQRISMidtrans();
        }

        // Konfirmasi hanya sah setelah QRIS dipilih (SRS 6.2 b.3)
        if (session(self::KUNCI_METODE) !== 'QRIS') {
            return redirect()->route('transaksi.index')->with('error', 'Metode pembayaran wajib dipilih');
        }

        $transaksi = $this->simpanTransaksi();

        return $this->keStrukQRIS($transaksi->id_transaksi);
    }

    /**
     * Tombol "Batal" di modal pembayaran: kembali ke POS, keranjang tetap.
     * Midtrans (S3-07): status dicek dulu. Sudah lunas → disimpan, bukan dibatalkan.
     */
    public function batalkanPembayaran(): RedirectResponse
    {
        $tagihan = $this->tagihanQRIS();

        if ($tagihan === null) {
            session()->forget(self::KUNCI_METODE);

            return redirect()->route('transaksi.index');
        }

        $pesanGagal = 'Midtrans tidak merespons, pembayaran QRIS belum dibatalkan. Coba lagi';
        $status = $this->midtrans->cekStatus($tagihan['order_id']);

        if ($status === null && $this->lepasTagihanTidakDitemukan($tagihan)) {
            return redirect()->route('transaksi.index')->with('warning', self::PESAN_QRIS_TIDAK_DITEMUKAN);
        }

        // Midtrans tetap tidak merespons / menolak key lama setelah QR habis: kasir tidak boleh terkunci
        if ($status === null && now()->greaterThan($this->batasBerlaku($tagihan)->addMinutes(self::MENIT_LEPAS_PAKSA))) {
            Log::warning('Tagihan QRIS dilepas tanpa jawaban Midtrans, cek di dashboard Midtrans',
                $this->dataLogQRIS($tagihan) + ['galat' => $this->midtrans->getGalat()]);
            $this->akhiriTagihan();

            return redirect()->route('transaksi.index')
                ->with('warning', 'Tagihan QRIS dilepas tanpa jawaban Midtrans. Cek order di dashboard Midtrans');
        }

        if ($status === null) {
            return redirect()->route('transaksi.index')->with('error', $this->pesanGagalMidtrans($pesanGagal));
        }

        $hasil = $this->midtrans->bacaStatus($status, $tagihan['order_id'], $tagihan['total']);

        // Pelanggan sudah membayar dan belum pernah gagal disimpan: simpan transaksinya
        if ($hasil === MidtransQRIS::LUNAS && $tagihan['gagal_simpan'] === null) {
            return $this->konfirmasiQRISMidtrans();
        }

        // Sudah dibayar tetapi tidak bisa disimpan (stok habis / tidak sesuai): pilihan 3 a
        if (in_array($hasil, [MidtransQRIS::LUNAS, MidtransQRIS::TIDAK_SESUAI], true)) {
            Log::warning('QRIS lunas dibatalkan kasir, perlu refund manual', $this->dataLogQRIS($tagihan));
        }

        if ($hasil === MidtransQRIS::MENUNGGU && ! $this->midtrans->batalkan($tagihan['order_id'])) {
            return redirect()->route('transaksi.index')->with('error', $this->pesanGagalMidtrans($pesanGagal));
        }

        $this->akhiriTagihan();

        return redirect()->route('transaksi.index')->with('success', 'Pembayaran QRIS dibatalkan');
    }

    /**
     * Struk digital (PembayaranView::tampilkanStruk(transaksi)). Method tambahan agar struk
     * punya alamat sendiri: bisa di-refresh, dan struk lama bisa dibuka lewat URL.
     * Uang diterima dan kembalian hanya ada untuk struk terakhir (dari session).
     */
    public function struk(string $id): View
    {
        $transaksi = Transaksi::cariById($id);
        $strukTerakhir = session(self::KUNCI_STRUK);

        $dataTunai = $transaksi->metode_pembayaran === 'Tunai'
            && is_array($strukTerakhir)
            && (int) ($strukTerakhir['id_transaksi'] ?? 0) === $transaksi->id_transaksi
            && isset($strukTerakhir['nominal_diterima'], $strukTerakhir['kembalian'])
                ? $strukTerakhir
                : null;

        return view('transaksi.struk', [
            'transaksi' => $transaksi,
            'detail' => $transaksi->getDetail(),
            'dataTunai' => $dataTunai,
        ]);
    }

    /**
     * Total harga keranjang = Σ harga menu saat ini × jumlah setiap baris (rupiah, bilangan bulat).
     */
    public function hitungTotal(): int
    {
        $keranjang = self::ambilKeranjang();
        $harga = Menu::whereIn('id_menu', array_column($keranjang, 'id_menu'))->pluck('harga', 'id_menu');

        return (int) collect($keranjang)->sum(fn (array $baris) => ($harga[$baris['id_menu']] ?? 0) * $baris['jumlah']);
    }

    /**
     * Isi keranjang dari session. Dipakai juga oleh ValidasiStokController.
     * Baris yang bentuknya tidak sesuai (mis. sisa format lama) diabaikan.
     *
     * @return array<string, array{id_menu: int, jumlah: int, catatan: ?string}>
     */
    public static function ambilKeranjang(): array
    {
        return array_filter(
            (array) session(self::KUNCI_KERANJANG, []),
            fn ($baris) => is_array($baris) && isset($baris['id_menu'], $baris['jumlah']),
        );
    }

    /**
     * Jumlah total satu menu di keranjang (semua baris catatannya).
     */
    public static function totalJumlahMenu(int|string $idMenu): int
    {
        return (int) collect(self::ambilKeranjang())
            ->where('id_menu', (int) $idMenu)
            ->sum('jumlah');
    }

    /**
     * Kembalian = nominal diterima − total harga keranjang (SRS 6.1 b.6, diisi otomatis).
     */
    private function hitungKembalian(int $nominal): int
    {
        return $nominal - $this->hitungTotal();
    }

    /**
     * Menyimpan transaksi dalam satu DB transaction (sequence 4.6.2 langkah 30–34):
     * kunci baris bahan baku → validasi ulang stok (SRS 6.2 b.5) → Transaksi::simpan()
     * → DetailTransaksi::simpan() per baris keranjang → kurangiStok(idTransaksi).
     * Jika ada yang gagal, semua dibatalkan (rollback) dan keranjang tetap.
     * Metode pembayaran dibaca dari session (diisi prosesTunai() / prosesQRIS()).
     */
    private function simpanTransaksi(): Transaksi
    {
        $keranjang = self::ambilKeranjang();
        $metode = session(self::KUNCI_METODE);
        abort_unless(in_array($metode, ['Tunai', 'QRIS'], true), 422);

        // Bahan yang dipakai keranjang, dibaca sebelum transaction dimulai, supaya perintah pertama
        // di dalam transaction adalah penguncian (stok yang dibaca sesudahnya pasti terbaru)
        $idBahan = Resep::whereIn('id_menu', array_column($keranjang, 'id_menu'))
            ->pluck('id_bahan_baku')->unique()->sort()->values()->all();

        $transaksi = DB::transaction(function () use ($keranjang, $metode, $idBahan): Transaksi {
            // Kasir lain yang menyimpan transaksi bersamaan menunggu sampai transaction ini selesai
            BahanBaku::whereIn('id_bahan_baku', $idBahan)->orderBy('id_bahan_baku')->lockForUpdate()->get();

            $this->validasiKeranjang();

            $transaksi = new Transaksi([
                'id_user' => auth()->id(),
                'tanggal' => now(),
                'total' => $this->hitungTotal(),
                'metode_pembayaran' => $metode,
            ]);
            $transaksi->simpan();

            // Harga satuan diambil dari database saat transaksi disimpan
            $harga = Menu::whereIn('id_menu', array_column($keranjang, 'id_menu'))->pluck('harga', 'id_menu');

            foreach ($keranjang as $baris) {
                $detail = new DetailTransaksi([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'id_menu' => $baris['id_menu'],
                    'jumlah' => $baris['jumlah'],
                    'harga' => $harga[$baris['id_menu']],
                    'catatan' => $baris['catatan'],
                ]);
                $detail->simpan();
            }

            $this->validasiStok->kurangiStok($transaksi->id_transaksi);

            return $transaksi;
        });

        session()->forget([self::KUNCI_KERANJANG, self::KUNCI_METODE]);

        return $transaksi;
    }

    /**
     * Pemeriksaan sebelum bayar dan saat simpan: keranjang tidak kosong (SRS 6.2 b.2),
     * semua menu masih Aktif, dan stok cukup untuk seluruh keranjang (SRS 6.2 b.1, b.5).
     * Jika gagal, tanda metode dihapus dan kasir dikembalikan ke POS dengan pesan
     * (di dalam DB transaction, exception ini sekaligus membatalkan penyimpanan).
     */
    private function validasiKeranjang(): void
    {
        $keranjang = self::ambilKeranjang();

        if ($keranjang === []) {
            $this->tolakPembayaran('Keranjang masih kosong');
        }

        $idMenu = array_values(array_unique(array_column($keranjang, 'id_menu')));
        $menuAktif = Menu::whereIn('id_menu', $idMenu)->where('status', 'Aktif')->get()->keyBy('id_menu');

        // Menu Hidden/terhapus: halaman POS membuangnya dari keranjang dan menampilkan "Menu [X] tidak tersedia"
        if ($menuAktif->count() !== count($idMenu)) {
            $this->tolakPembayaran(null);
        }

        foreach ($idMenu as $id) {
            if (! $this->validasiStok->validasiStok($id, self::totalJumlahMenu($id))) {
                $this->tolakPembayaran($this->pesanStokGagal($menuAktif[$id]));
            }
        }
    }

    /**
     * Membatalkan proses bayar: kembali ke POS (keranjang tetap), dengan toast error jika ada pesan.
     */
    private function tolakPembayaran(?string $pesan): never
    {
        session()->forget(self::KUNCI_METODE);

        $redirect = redirect()->route('transaksi.index');

        throw new HttpResponseException($pesan !== null ? $redirect->with('error', $pesan) : $redirect);
    }

    /**
     * Struk setelah QRIS disimpan (tanpa uang diterima dan kembalian).
     */
    private function keStrukQRIS(int $idTransaksi): RedirectResponse
    {
        session()->put(self::KUNCI_STRUK, [
            'id_transaksi' => $idTransaksi,
            'nominal_diterima' => null,
            'kembalian' => null,
        ]);

        return redirect()->route('transaksi.struk', $idTransaksi)
            ->with('success', 'Transaksi berhasil disimpan');
    }

    /**
     * Midtrans (S3-07): satu pembayaran hanya boleh menjadi satu transaksi. Permintaan yang datang
     * bersamaan (klik ganda, dua tab) menunggu kunci; yang datang belakangan menemukan penanda.
     */
    private function konfirmasiQRISMidtrans(): RedirectResponse
    {
        $tagihan = $this->tagihanQRIS();

        if ($tagihan === null) {
            return redirect()->route('transaksi.index')->with('error', 'Metode pembayaran wajib dipilih');
        }

        try {
            return Cache::lock('qris:'.$tagihan['order_id'], 30)
                ->block(15, fn () => $this->simpanQRISMidtrans($tagihan));
        } catch (LockTimeoutException) {
            // Permintaan lain masih menyimpan; pengecekan berkala akan melanjutkan
            return redirect()->route('transaksi.index');
        }
    }

    /**
     * Dijalankan di dalam kunci: cek penanda → cek ulang status, order_id, dan nominal ke Midtrans
     * → cek keranjang sama dengan yang ditagih → simpanTransaksi() → pasang penanda.
     *
     * @param  array<string, mixed>  $tagihan
     */
    private function simpanQRISMidtrans(array $tagihan): RedirectResponse
    {
        $orderId = $tagihan['order_id'];
        $idSelesai = Cache::get('qris-selesai:'.$orderId);

        if ($idSelesai !== null) {
            // Session request ini dibaca sebelum request lain selesai, jadi masih berisi keranjang lama
            session()->forget([self::KUNCI_KERANJANG, self::KUNCI_QRIS, self::KUNCI_METODE]);

            return $this->keStrukQRIS((int) $idSelesai);
        }

        $status = $this->midtrans->cekStatus($orderId);

        if ($status === null && $this->lepasTagihanTidakDitemukan($tagihan)) {
            return redirect()->route('transaksi.index')->with('error', self::PESAN_QRIS_TIDAK_DITEMUKAN);
        }

        if ($status === null) {
            return redirect()->route('transaksi.index')
                ->with('error', $this->pesanGagalMidtrans('Gagal mengecek status, mencoba lagi…'));
        }

        $hasil = $this->midtrans->bacaStatus($status, $orderId, $tagihan['total']);

        if ($hasil === MidtransQRIS::MENUNGGU) {
            return redirect()->route('transaksi.index')->with('error', 'Pembayaran QRIS belum diterima');
        }

        if ($hasil === MidtransQRIS::KEDALUWARSA || $hasil === MidtransQRIS::BATAL) {
            $this->akhiriTagihan();

            return redirect()->route('transaksi.index')->with('error', $hasil === MidtransQRIS::KEDALUWARSA
                ? 'QR kedaluwarsa, silakan pilih QRIS lagi'
                : 'Pembayaran QRIS dibatalkan');
        }

        // Nominal/order tidak cocok, atau keranjang/harga berubah sejak tagihan dibuat
        if ($hasil === MidtransQRIS::TIDAK_SESUAI
            || $this->sidikKeranjang() !== $tagihan['sidik']
            || $this->hitungTotal() !== $tagihan['total']) {
            return $this->tandaiGagalSimpan($tagihan, 'Pembayaran QRIS tidak sesuai dengan keranjang');
        }

        session()->put(self::KUNCI_METODE, 'QRIS');

        try {
            $transaksi = $this->simpanTransaksi();
        } catch (HttpResponseException) {
            // Stok habis / menu berubah setelah pelanggan membayar: transaksi dibatalkan (rollback)
            $bahanKurang = $this->validasiStok->getBahanKurang();

            return $this->tandaiGagalSimpan($tagihan, $bahanKurang !== null
                ? "Pembayaran sudah diterima, tetapi stok {$bahanKurang} tidak mencukupi. Tambah stok lalu coba simpan lagi"
                : 'Pembayaran sudah diterima, tetapi transaksi gagal disimpan. Periksa menu di keranjang lalu coba simpan lagi');
        }

        Cache::put('qris-selesai:'.$orderId, $transaksi->id_transaksi, now()->addDay());
        session()->forget(self::KUNCI_QRIS);

        return $this->keStrukQRIS($transaksi->id_transaksi);
    }

    /**
     * Pembayaran sudah diterima Midtrans tetapi tidak bisa disimpan. Tagihan tetap ada supaya
     * kasir bisa "Coba Simpan Lagi" (setelah stok ditambah) atau Batal (dicatat perlu refund).
     *
     * @param  array<string, mixed>  $tagihan
     */
    private function tandaiGagalSimpan(array $tagihan, string $pesan): RedirectResponse
    {
        Log::warning('QRIS lunas tetapi transaksi gagal disimpan', $this->dataLogQRIS($tagihan) + ['alasan' => $pesan]);

        session()->put(self::KUNCI_QRIS.'.gagal_simpan', $pesan);

        return redirect()->route('transaksi.index')->with('error', $pesan);
    }

    /**
     * Midtrans menjawab tagihan tidak ditemukan (404): tagihan dilepas dari session supaya kasir
     * tidak terkunci, dan dicatat di log. Keranjang tetap. False jika galatnya bukan 404.
     *
     * @param  array<string, mixed>  $tagihan
     */
    private function lepasTagihanTidakDitemukan(array $tagihan): bool
    {
        if ($this->midtrans->getGalat() !== MidtransQRIS::GALAT_TIDAK_DITEMUKAN) {
            return false;
        }

        Log::warning('Tagihan QRIS tidak ditemukan di Midtrans, tagihan dilepas', $this->dataLogQRIS($tagihan));
        $this->akhiriTagihan();

        return true;
    }

    /**
     * Batas berlaku QR (WIB) yang tersimpan saat tagihan dibuat.
     *
     * @param  array<string, mixed>  $tagihan
     */
    private function batasBerlaku(array $tagihan): Carbon
    {
        return Carbon::parse($tagihan['berlaku_sampai'])->timezone(config('app.timezone'));
    }

    /**
     * Tagihan Midtrans yang sedang berjalan, atau null (tidak ada tagihan / Midtrans mati).
     *
     * @return array{order_id: string, total: int, sidik: string, url_qr: string, berlaku_sampai: string, gagal_simpan: ?string}|null
     */
    private function tagihanQRIS(): ?array
    {
        if (! $this->midtrans->aktif()) {
            return null;
        }

        $tagihan = session(self::KUNCI_QRIS);

        if (! is_array($tagihan) || ! isset($tagihan['order_id'], $tagihan['total'], $tagihan['sidik'])) {
            return null;
        }

        return $tagihan + ['url_qr' => '', 'berlaku_sampai' => '', 'gagal_simpan' => null];
    }

    /**
     * Keranjang dan Tunai ditolak selama tagihan QRIS berjalan (keputusan 4).
     */
    private function tolakJikaQRISBerjalan(): void
    {
        if ($this->tagihanQRIS() !== null) {
            throw new HttpResponseException(
                redirect()->route('transaksi.index')->with('error', self::PESAN_QRIS_BERJALAN),
            );
        }
    }

    /**
     * Menghapus tagihan QRIS dari session; keranjang tetap.
     *
     * @return array{}
     */
    private function akhiriTagihan(): array
    {
        session()->forget([self::KUNCI_QRIS, self::KUNCI_METODE]);

        return [];
    }

    /**
     * order_id unik: SPERA-{id_user}-{YmdHis}-{6 huruf acak}, maks. 50 karakter (batas Midtrans).
     */
    private function buatOrderId(): string
    {
        return 'SPERA-'.auth()->id().'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(6));
    }

    /**
     * Sidik keranjang: berubah jika baris, jumlah, atau catatan berubah.
     */
    private function sidikKeranjang(): string
    {
        return sha1((string) json_encode(self::ambilKeranjang()));
    }

    /**
     * Key ditolak Midtrans (401) selalu diberitahukan, tidak diam-diam kembali ke manual (keputusan 5).
     */
    private function pesanGagalMidtrans(string $pesanLain): string
    {
        return $this->midtrans->getGalat() === MidtransQRIS::GALAT_KUNCI_DITOLAK
            ? 'Server Key Midtrans ditolak, periksa pengaturan MIDTRANS_SERVER_KEY'
            : $pesanLain;
    }

    /**
     * Data log QRIS: tanpa Server Key dan tanpa isi respons Midtrans.
     *
     * @param  array<string, mixed>  $tagihan
     * @return array<string, mixed>
     */
    private function dataLogQRIS(array $tagihan): array
    {
        return [
            'order_id' => $tagihan['order_id'],
            'total' => $tagihan['total'],
            'id_user' => auth()->id(),
        ];
    }

    private static function rupiah(int $nilai): string
    {
        return 'Rp '.number_format($nilai, 0, ',', '.');
    }

    /**
     * Kunci baris keranjang dari menu + catatan. Spasi di awal/akhir dibuang dan huruf besar/kecil
     * dianggap sama, jadi "Kurang gula" dan "kurang gula " masuk baris yang sama.
     * Teks catatan tidak ikut di kunci, sehingga tidak muncul di URL.
     */
    private function buatKunci(int $idMenu, string $catatan): string
    {
        return $idMenu.'-'.substr(sha1(mb_strtolower(trim($catatan))), 0, 8);
    }

    /**
     * Membuang baris menu yang sudah Hidden atau terhapus dari keranjang,
     * lalu memberi tahu kasir: "Menu [Nama Menu] tidak tersedia".
     */
    private function buangMenuTidakTersedia(): void
    {
        $keranjang = self::ambilKeranjang();
        if ($keranjang === []) {
            return;
        }

        $idMenu = array_unique(array_column($keranjang, 'id_menu'));
        $menuAktif = Menu::whereIn('id_menu', $idMenu)->where('status', 'Aktif')->pluck('id_menu')->all();
        $dibuang = array_diff($idMenu, $menuAktif);
        if ($dibuang === []) {
            return;
        }

        session()->put(
            self::KUNCI_KERANJANG,
            array_filter($keranjang, fn (array $baris) => ! in_array($baris['id_menu'], $dibuang)),
        );
        session()->forget(self::KUNCI_METODE);

        $namaMenu = Menu::whereIn('id_menu', $dibuang)->orderBy('nama_menu')->pluck('nama_menu');
        if ($namaMenu->isNotEmpty()) {
            session()->now('warning', 'Menu '.$namaMenu->join(', ').' tidak tersedia');
        }
    }

    /**
     * Pesan saat validasi stok gagal: bahan kurang, atau menu belum memiliki resep.
     */
    private function pesanStokGagal(Menu $menu): string
    {
        $bahanKurang = $this->validasiStok->getBahanKurang();

        return $bahanKurang !== null
            ? "Stok {$bahanKurang} tidak mencukupi"
            : "Menu {$menu->nama_menu} belum memiliki resep";
    }
}
