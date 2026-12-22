<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\MidtransQRIS;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pengujian pembayaran QRIS Midtrans Sandbox (S3-07, permintaan dosen di luar SRS), Tahap 1.
 * Semua permintaan ke Midtrans dipalsukan dengan Http::fake(); key di sini palsu.
 */
class MidtransQRISTest extends TestCase
{
    use RefreshDatabase;

    private const KEY_PALSU = 'SB-Mid-server-uji-palsu';

    private const URL_QR = 'https://api.sandbox.midtrans.com/v2/qris/uji-123/qr-code';

    private User $kasir;

    private BahanBaku $susu;

    private Menu $aren;

    /** Isian yang menimpa balasan status palsu, mis. ['transaction_status' => 'settlement'] */
    private array $statusMidtrans = ['status_code' => '201', 'transaction_status' => 'pending'];

    private bool $statusPutus = false;

    /** Kode HTTP error untuk cek status (mis. 404 tidak ditemukan, 401 key ditolak) */
    private ?int $statusHttpGagal = null;

    /** Balasan charge palsu: null = berhasil; 'putus' = tidak merespons; int = kode HTTP error */
    private string|int|null $chargeGagal = null;

    private bool $cancelPutus = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Log::spy();

        config(['services.midtrans.aktif' => true, 'services.midtrans.server_key' => self::KEY_PALSU]);

        $this->kasir = User::factory()->kasir()->create(['nama' => 'Kasir Satu']);

        $kopi = $this->buatBahan('Biji Kopi', 'gram', 1000);
        $this->susu = $this->buatBahan('Susu UHT', 'ml', 1000);

        $kategori = KategoriMenu::create(['nama_kategori' => 'Kopi']);
        $this->aren = Menu::create([
            'id_kategori' => $kategori->id_kategori,
            'nama_menu' => 'Aren Latte',
            'harga' => 19000,
            'status' => 'Aktif',
        ]);
        Resep::create(['id_menu' => $this->aren->id_menu, 'id_bahan_baku' => $kopi->id_bahan_baku, 'jumlah_bahan' => 18]);
        Resep::create(['id_menu' => $this->aren->id_menu, 'id_bahan_baku' => $this->susu->id_bahan_baku, 'jumlah_bahan' => 8.08]);

        Http::preventStrayRequests();
        Http::fake(fn (Request $request) => $this->balasanMidtrans($request));
    }

    private function buatBahan(string $nama, string $satuan, float $stok): BahanBaku
    {
        return BahanBaku::create([
            'nama_bahan' => $nama, 'satuan' => $satuan, 'stok' => $stok, 'stok_minimum' => 0, 'harga_beli' => 100,
        ]);
    }

    /**
     * Midtrans palsu: charge, status, dan cancel. order_id status/cancel diambil dari URL.
     */
    private function balasanMidtrans(Request $request): mixed
    {
        $url = $request->url();

        if (str_ends_with($url, '/v2/charge')) {
            return match (true) {
                $this->chargeGagal === 'putus' => Http::failedConnection(),
                is_int($this->chargeGagal) => Http::response(['status_code' => (string) $this->chargeGagal, 'status_message' => 'gagal'], $this->chargeGagal),
                default => Http::response([
                    'status_code' => '201',
                    'transaction_status' => 'pending',
                    'order_id' => $request->data()['transaction_details']['order_id'],
                    'gross_amount' => $request->data()['transaction_details']['gross_amount'].'.00',
                    'payment_type' => 'qris',
                    'actions' => [['name' => 'generate-qr-code', 'method' => 'GET', 'url' => self::URL_QR]],
                ]),
            };
        }

        if (preg_match('#/v2/([^/]+)/status$#', $url, $bagian)) {
            if ($this->statusHttpGagal !== null) {
                return Http::response(['status_code' => (string) $this->statusHttpGagal, 'status_message' => 'gagal'], $this->statusHttpGagal);
            }

            return $this->statusPutus ? Http::failedConnection() : Http::response(array_merge([
                'status_code' => '200',
                'order_id' => rawurldecode($bagian[1]),
                'gross_amount' => '19000.00',
                'payment_type' => 'qris',
                'currency' => 'IDR',
            ], $this->statusMidtrans));
        }

        if (preg_match('#/v2/([^/]+)/cancel$#', $url, $bagian)) {
            return $this->cancelPutus ? Http::failedConnection() : Http::response([
                'status_code' => '200', 'transaction_status' => 'cancel', 'order_id' => rawurldecode($bagian[1]),
            ]);
        }

        return Http::response([], 404);
    }

    private function lunas(array $tambahan = []): void
    {
        $this->statusMidtrans = array_merge(['status_code' => '200', 'transaction_status' => 'settlement'], $tambahan);
    }

    private function tambahAren(int $jumlah = 1): TestResponse
    {
        return $this->actingAs($this->kasir)
            ->post(route('transaksi.keranjang.tambah', $this->aren->id_menu), ['jumlah' => $jumlah]);
    }

    private function pilihQRIS(array $data = []): TestResponse
    {
        return $this->actingAs($this->kasir)->post(route('transaksi.qris'), $data);
    }

    private function cekStatus(): TestResponse
    {
        return $this->actingAs($this->kasir)->getJson(route('transaksi.qris.status'));
    }

    private function konfirmasi(): TestResponse
    {
        return $this->actingAs($this->kasir)->post(route('transaksi.qris.konfirmasi'));
    }

    private function batal(): TestResponse
    {
        return $this->actingAs($this->kasir)->post(route('transaksi.batal'));
    }

    /** Menyiapkan 1 Aren Latte dengan tagihan QRIS berjalan */
    private function tagihanBerjalan(): array
    {
        $this->tambahAren();
        $this->pilihQRIS()->assertRedirect(route('transaksi.index'));

        return session('qris_midtrans');
    }

    private function jumlahPermintaan(string $akhiran): int
    {
        return Http::recorded(fn (Request $request) => str_ends_with($request->url(), $akhiran))->count();
    }

    // ---------- Pengaturan .env ----------

    public function test_midtrans_mati_qris_tetap_manual_tanpa_menghubungi_midtrans(): void
    {
        config(['services.midtrans.aktif' => false]);
        $this->tambahAren();

        $this->pilihQRIS()->assertRedirect(route('transaksi.index'));
        $this->assertSame('QRIS', session('metode_pembayaran'));
        $this->assertNull(session('qris_midtrans'));

        $this->konfirmasi()->assertRedirect(route('transaksi.struk', Transaksi::first()->id_transaksi));
        $this->assertSame('QRIS', Transaksi::first()->metode_pembayaran);
        Http::assertNothingSent();
    }

    public function test_key_kosong_kembali_manual_dan_dicatat_di_log(): void
    {
        config(['services.midtrans.server_key' => '']);
        $this->tambahAren();

        $this->pilihQRIS()->assertRedirect(route('transaksi.index'));

        $this->assertSame('QRIS', session('metode_pembayaran'));
        $this->assertNull(session('qris_midtrans'));
        Http::assertNothingSent();
        // Dicatat sekali per request (tambah ke keranjang + pilih QRIS = 2 request)
        Log::shouldHaveReceived('warning')
            ->with('Midtrans tidak dipakai: MIDTRANS_SERVER_KEY kosong, QRIS dikonfirmasi manual')->twice();
    }

    public function test_key_berawalan_mid_server_juga_dipakai(): void
    {
        config(['services.midtrans.server_key' => 'Mid-server-uji-palsu']);

        $this->tagihanBerjalan();

        $this->assertSame(1, $this->jumlahPermintaan('/v2/charge'));
    }

    // ---------- Membuat tagihan (prosesQRIS) ----------

    public function test_proses_qris_membuat_tagihan_sandbox_dengan_total_dari_server(): void
    {
        $this->travelTo(now()->setTime(14, 0));
        $this->tambahAren(2);

        // Nominal dari browser diabaikan
        $this->pilihQRIS(['total' => 1, 'gross_amount' => 1])->assertRedirect(route('transaksi.index'));

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://api.sandbox.midtrans.com/v2/charge'
                && $request->method() === 'POST'
                && $request->header('Authorization')[0] === 'Basic '.base64_encode(self::KEY_PALSU.':')
                && $request['payment_type'] === 'qris'
                && $request['transaction_details']['gross_amount'] === 38000
                && str_starts_with($request['transaction_details']['order_id'], 'SPERA-'.$this->kasir->id_user.'-')
                && strlen($request['transaction_details']['order_id']) <= 50
                && $request['custom_expiry'] === ['expiry_duration' => 15, 'unit' => 'minute'];
        });

        $tagihan = session('qris_midtrans');
        $this->assertSame(38000, $tagihan['total']);
        $this->assertSame(self::URL_QR, $tagihan['url_qr']);
        $this->assertSame(now()->addMinutes(15)->toIso8601String(), $tagihan['berlaku_sampai']);
        $this->actingAs($this->kasir)->get(route('transaksi.index'))->assertSee('Berlaku sampai 14:15 WIB');
        $this->assertNull($tagihan['gagal_simpan']);
        $this->assertSame('QRIS', session('metode_pembayaran'));
        $this->assertSame(0, Transaksi::count());
    }

    public function test_semua_permintaan_hanya_ke_alamat_sandbox(): void
    {
        $this->tagihanBerjalan();
        $this->cekStatus();
        $this->batal();

        // charge + cek status + (batal: cek status + cancel)
        $this->assertSame(4, Http::recorded()->count());
        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), MidtransQRIS::ALAMAT_SANDBOX.'/v2/'));
        $this->assertSame(0, Http::recorded(fn (Request $request) => ! str_starts_with($request->url(), MidtransQRIS::ALAMAT_SANDBOX.'/'))->count());
    }

    public function test_klik_qris_berulang_tidak_membuat_tagihan_baru(): void
    {
        $tagihan = $this->tagihanBerjalan();

        $this->pilihQRIS()->assertRedirect(route('transaksi.index'));
        $this->pilihQRIS();

        $this->assertSame(1, $this->jumlahPermintaan('/v2/charge'));
        $this->assertSame($tagihan['order_id'], session('qris_midtrans.order_id'));
    }

    public function test_midtrans_tidak_merespons_saat_membuat_tagihan(): void
    {
        $this->chargeGagal = 'putus';
        $this->tambahAren();

        $this->pilihQRIS()
            ->assertRedirect(route('transaksi.index'))
            ->assertSessionHas('error', 'Midtrans tidak merespons, coba lagi atau gunakan Tunai');

        $this->assertNull(session('qris_midtrans'));
        $this->assertNull(session('metode_pembayaran'));
        $this->assertCount(1, session('keranjang'));
    }

    public function test_key_ditolak_midtrans_menampilkan_pesan_tanpa_kembali_ke_manual(): void
    {
        $this->chargeGagal = 401;
        $this->tambahAren();

        $this->pilihQRIS()->assertSessionHas('error', 'Server Key Midtrans ditolak, periksa pengaturan MIDTRANS_SERVER_KEY');

        $this->assertNull(session('qris_midtrans'));
        $this->assertNull(session('metode_pembayaran'));

        // Log tidak memuat Server Key
        Log::shouldHaveReceived('warning')->withArgs(fn (string $pesan, array $data = []) => $pesan === 'Midtrans gagal'
            && $data['http'] === 401
            && ! str_contains(json_encode($data), self::KEY_PALSU))->once();
    }

    public function test_server_error_midtrans_dianggap_tidak_merespons(): void
    {
        $this->chargeGagal = 500;
        $this->tambahAren();

        $this->pilihQRIS()->assertSessionHas('error', 'Midtrans tidak merespons, coba lagi atau gunakan Tunai');
        $this->assertNull(session('qris_midtrans'));
    }

    public function test_keranjang_kosong_tidak_membuat_tagihan(): void
    {
        $this->pilihQRIS()->assertSessionHas('error', 'Keranjang masih kosong');

        Http::assertNothingSent();
    }

    // ---------- Pengecekan berkala (cekStatusQRIS) ----------

    public function test_cek_status_tanpa_tagihan(): void
    {
        $this->cekStatus()->assertOk()->assertExactJson(['status' => 'tidak_ada']);
        Http::assertNothingSent();
    }

    public function test_tamu_tidak_bisa_cek_status(): void
    {
        $this->get(route('transaksi.qris.status'))->assertRedirect('/login');
    }

    public function test_cek_status_menunggu(): void
    {
        $this->tagihanBerjalan();

        $this->cekStatus()->assertOk()->assertExactJson(['status' => 'menunggu']);
    }

    public function test_cek_status_lunas_tidak_menyimpan_transaksi(): void
    {
        $this->tagihanBerjalan();
        $this->lunas();

        $this->cekStatus()->assertExactJson(['status' => 'lunas']);

        $this->assertSame(0, Transaksi::count());
        $this->assertNotNull(session('qris_midtrans'));
    }

    public function test_cek_status_galat_saat_midtrans_tidak_merespons(): void
    {
        $this->tagihanBerjalan();
        $this->statusPutus = true;

        $this->cekStatus()->assertExactJson(['status' => 'galat', 'pesan' => 'Gagal mengecek status, mencoba lagi…']);
        $this->assertNotNull(session('qris_midtrans'));
    }

    public function test_kedaluwarsa_hanya_jika_midtrans_menyatakan_expire(): void
    {
        $this->tagihanBerjalan();

        // Jam server sudah lewat 15 menit, tetapi Midtrans masih pending: belum dianggap kedaluwarsa
        $this->travel(20)->minutes();
        $this->cekStatus()->assertExactJson(['status' => 'menunggu']);
        $this->assertNotNull(session('qris_midtrans'));

        // Pembayaran di detik terakhir tetap terbaca
        $this->lunas();
        $this->cekStatus()->assertExactJson(['status' => 'lunas']);

        $this->statusMidtrans = ['status_code' => '407', 'transaction_status' => 'expire'];
        $this->cekStatus()->assertExactJson(['status' => 'kedaluwarsa', 'pesan' => 'QR kedaluwarsa, silakan pilih QRIS lagi']);
        $this->assertNull(session('qris_midtrans'));
        $this->assertNull(session('metode_pembayaran'));
        $this->assertCount(1, session('keranjang'));
    }

    #[DataProvider('statusBatal')]
    public function test_cek_status_batal_dari_midtrans(string $status): void
    {
        $this->tagihanBerjalan();
        $this->statusMidtrans = ['status_code' => '202', 'transaction_status' => $status];

        $this->cekStatus()->assertExactJson(['status' => 'batal', 'pesan' => 'Pembayaran QRIS dibatalkan']);
        $this->assertNull(session('qris_midtrans'));
    }

    public static function statusBatal(): array
    {
        return [['cancel'], ['deny'], ['failure']];
    }

    public function test_server_key_tidak_dikirim_ke_browser(): void
    {
        $this->tagihanBerjalan();

        $this->assertStringNotContainsString(self::KEY_PALSU, $this->cekStatus()->getContent());
        $this->assertStringNotContainsString(self::KEY_PALSU, $this->actingAs($this->kasir)->get(route('transaksi.index'))->getContent());
    }

    // ---------- Konfirmasi dan simpan (konfirmasiQRIS) ----------

    public function test_konfirmasi_lunas_menyimpan_transaksi_dan_mengurangi_stok(): void
    {
        $tagihan = $this->tagihanBerjalan();
        $this->lunas();

        $respon = $this->konfirmasi();

        $transaksi = Transaksi::first();
        $respon->assertRedirect(route('transaksi.struk', $transaksi->id_transaksi))
            ->assertSessionHas('success', 'Transaksi berhasil disimpan');
        $this->assertSame(19000, $transaksi->total);
        $this->assertSame('QRIS', $transaksi->metode_pembayaran);
        $this->assertSame($this->kasir->id_user, $transaksi->id_user);
        $this->assertSame('991.92', $this->susu->fresh()->stok);

        $this->assertSame([], session('keranjang', []));
        $this->assertNull(session('qris_midtrans'));
        $this->assertSame($transaksi->id_transaksi, Cache::get('qris-selesai:'.$tagihan['order_id']));

        // Sebelum menyimpan, server mengecek ulang ke Midtrans
        $this->assertSame(1, $this->jumlahPermintaan('/status'));
    }

    public function test_satu_pembayaran_hanya_satu_transaksi(): void
    {
        $tagihan = $this->tagihanBerjalan();
        $keranjang = session('keranjang');
        $this->lunas();

        $this->konfirmasi();
        $idTransaksi = Transaksi::first()->id_transaksi;

        // Klik kedua dengan session yang sudah bersih
        $this->konfirmasi()->assertSessionHas('error', 'Metode pembayaran wajib dipilih');

        // Permintaan bersamaan: session-nya masih versi lama (keranjang + tagihan), penanda mencegah simpan ganda
        $this->withSession(['keranjang' => $keranjang, 'qris_midtrans' => $tagihan, 'metode_pembayaran' => 'QRIS'])
            ->konfirmasi()
            ->assertRedirect(route('transaksi.struk', $idTransaksi));

        $this->assertSame(1, Transaksi::count());
        $this->assertSame('991.92', $this->susu->fresh()->stok);
        $this->assertSame([], session('keranjang', []));
        $this->assertNull(session('qris_midtrans'));
    }

    public function test_konfirmasi_ditolak_jika_belum_lunas(): void
    {
        $this->tagihanBerjalan();

        $this->konfirmasi()->assertSessionHas('error', 'Pembayaran QRIS belum diterima');

        $this->assertSame(0, Transaksi::count());
        $this->assertNotNull(session('qris_midtrans'));
    }

    public function test_konfirmasi_tanpa_tagihan_ditolak(): void
    {
        $this->tambahAren();

        $this->konfirmasi()->assertSessionHas('error', 'Metode pembayaran wajib dipilih');
        $this->assertSame(0, Transaksi::count());
        Http::assertNothingSent();
    }

    #[DataProvider('dataMidtransTidakCocok')]
    public function test_konfirmasi_ditolak_jika_data_midtrans_tidak_cocok(array $status): void
    {
        $this->tagihanBerjalan();
        $this->lunas($status);

        $this->konfirmasi()->assertSessionHas('error', 'Pembayaran QRIS tidak sesuai dengan keranjang');

        $this->assertSame(0, Transaksi::count());
        $this->assertSame('Pembayaran QRIS tidak sesuai dengan keranjang', session('qris_midtrans.gagal_simpan'));
        Log::shouldHaveReceived('warning')->with('QRIS lunas tetapi transaksi gagal disimpan', \Mockery::type('array'))->once();
    }

    public static function dataMidtransTidakCocok(): array
    {
        return [
            'nominal lebih 1 rupiah' => [['gross_amount' => '19001.00']],
            'nominal kurang' => [['gross_amount' => '18999.99']],
            'nominal pecahan' => [['gross_amount' => '19000.50']],
            'order_id lain' => [['order_id' => 'SPERA-lain']],
            'bukan qris' => [['payment_type' => 'gopay']],
        ];
    }

    #[DataProvider('dataNominal')]
    public function test_gross_amount_teks_dibandingkan_dengan_benar(mixed $grossAmount, bool $sama): void
    {
        $this->assertSame($sama, MidtransQRIS::nominalSama($grossAmount, 19000));
    }

    public static function dataNominal(): array
    {
        return [
            '"19000.00"' => ['19000.00', true],
            '"19000.0"' => ['19000.0', true],
            '"19000"' => ['19000', true],
            'angka 19000' => [19000, true],
            '"19000.50"' => ['19000.50', false],
            '"19000.01"' => ['19000.01', false],
            '"18999.99"' => ['18999.99', false],
            '"190000.00"' => ['190000.00', false],
            '"019000.00"' => ['019000.00', false],
            '"19000.000"' => ['19000.000', false],
            '"1.9e4"' => ['1.9e4', false],
            '" 19000.00"' => [' 19000.00', false],
            '"19.000,00"' => ['19.000,00', false],
            'float 19000.0' => [19000.0, false],
            'kosong' => ['', false],
            'null' => [null, false],
        ];
    }

    public function test_konfirmasi_saat_midtrans_tidak_merespons(): void
    {
        $this->tagihanBerjalan();
        $this->statusPutus = true;

        $this->konfirmasi()->assertSessionHas('error', 'Gagal mengecek status, mencoba lagi…');
        $this->assertSame(0, Transaksi::count());
        $this->assertNotNull(session('qris_midtrans'));
    }

    public function test_konfirmasi_saat_kedaluwarsa(): void
    {
        $this->tagihanBerjalan();
        $this->statusMidtrans = ['status_code' => '407', 'transaction_status' => 'expire'];

        $this->konfirmasi()->assertSessionHas('error', 'QR kedaluwarsa, silakan pilih QRIS lagi');
        $this->assertSame(0, Transaksi::count());
        $this->assertNull(session('qris_midtrans'));
        $this->assertCount(1, session('keranjang'));
    }

    public function test_harga_berubah_setelah_tagihan_dibuat_tidak_disimpan(): void
    {
        $this->tagihanBerjalan();
        $this->aren->update(['harga' => 20000]);
        $this->lunas();

        $this->konfirmasi()->assertSessionHas('error', 'Pembayaran QRIS tidak sesuai dengan keranjang');
        $this->assertSame(0, Transaksi::count());
    }

    // ---------- Stok habis setelah pelanggan membayar ----------

    public function test_stok_habis_setelah_lunas_lalu_coba_simpan_lagi(): void
    {
        $this->tagihanBerjalan();
        $this->lunas();
        $this->susu->update(['stok' => 5]);

        $pesan = 'Pembayaran sudah diterima, tetapi stok Susu UHT tidak mencukupi. Tambah stok lalu coba simpan lagi';
        $this->konfirmasi()->assertRedirect(route('transaksi.index'))->assertSessionHas('error', $pesan);

        $this->assertSame(0, Transaksi::count());
        $this->assertSame('5.00', $this->susu->fresh()->stok);
        Log::shouldHaveReceived('warning')->withArgs(fn (string $teks, array $data = []) => $teks === 'QRIS lunas tetapi transaksi gagal disimpan'
            && $data['total'] === 19000 && $data['id_user'] === $this->kasir->id_user)->once();

        // Pengecekan berkala berhenti dan menampilkan pesan, tanpa menghubungi Midtrans lagi
        $jumlahCek = $this->jumlahPermintaan('/status');
        $this->cekStatus()->assertExactJson(['status' => 'gagal_simpan', 'pesan' => $pesan]);
        $this->assertSame($jumlahCek, $this->jumlahPermintaan('/status'));

        // Admin menambah stok, kasir menekan "Coba Simpan Lagi" (konfirmasiQRIS)
        $this->susu->update(['stok' => 1000]);
        $respon = $this->konfirmasi();

        $respon->assertRedirect(route('transaksi.struk', Transaksi::first()->id_transaksi));
        $this->assertSame(1, Transaksi::count());
        $this->assertSame('991.92', $this->susu->fresh()->stok);
    }

    public function test_menu_hidden_saat_menunggu_tetap_di_keranjang_dan_gagal_disimpan(): void
    {
        $this->tagihanBerjalan();
        $this->aren->setStatus('Hidden');

        // Halaman POS tidak membuang menu selama tagihan berjalan
        $this->actingAs($this->kasir)->get(route('transaksi.index'))->assertDontSee('Menu Aren Latte tidak tersedia');
        $this->assertCount(1, session('keranjang'));

        $this->lunas();
        $this->konfirmasi()->assertSessionHas('error',
            'Pembayaran sudah diterima, tetapi transaksi gagal disimpan. Periksa menu di keranjang lalu coba simpan lagi');
        $this->assertSame(0, Transaksi::count());
    }

    // ---------- Keranjang dan Tunai diblokir ----------

    public function test_keranjang_dan_tunai_diblokir_selama_tagihan_berjalan(): void
    {
        $this->tagihanBerjalan();
        $keranjang = session('keranjang');
        $kunci = array_key_first($keranjang);
        $pesan = 'Selesaikan atau batalkan pembayaran QRIS terlebih dahulu';

        $this->tambahAren()->assertSessionHas('error', $pesan);
        $this->actingAs($this->kasir)->patch(route('transaksi.keranjang.ubah', $kunci), ['aksi' => 'tambah'])
            ->assertSessionHas('error', $pesan);
        $this->actingAs($this->kasir)->delete(route('transaksi.keranjang.hapus', $kunci))->assertSessionHas('error', $pesan);
        $this->actingAs($this->kasir)->post(route('transaksi.tunai'), ['nominal' => 20000])->assertSessionHas('error', $pesan);

        $this->assertSame($keranjang, session('keranjang'));
        $this->assertNotNull(session('qris_midtrans'));
        $this->assertSame(0, Transaksi::count());
    }

    // ---------- Batal ----------

    public function test_batal_saat_menunggu_membatalkan_tagihan_di_midtrans(): void
    {
        $tagihan = $this->tagihanBerjalan();

        $this->batal()->assertRedirect(route('transaksi.index'))->assertSessionHas('success', 'Pembayaran QRIS dibatalkan');

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === MidtransQRIS::ALAMAT_SANDBOX.'/v2/'.$tagihan['order_id'].'/cancel');
        $this->assertNull(session('qris_midtrans'));
        $this->assertNull(session('metode_pembayaran'));
        $this->assertCount(1, session('keranjang'));

        // Keranjang bisa diubah lagi
        $this->tambahAren()->assertSessionMissing('error');
    }

    public function test_batal_saat_sudah_lunas_menyimpan_transaksi(): void
    {
        $this->tagihanBerjalan();
        $this->lunas();

        $this->batal()->assertRedirect(route('transaksi.struk', Transaksi::first()->id_transaksi));

        $this->assertSame(1, Transaksi::count());
        $this->assertSame(0, $this->jumlahPermintaan('/cancel'));
    }

    public function test_batal_saat_midtrans_tidak_merespons_tagihan_tetap(): void
    {
        $this->tagihanBerjalan();
        $this->cancelPutus = true;

        $this->batal()->assertSessionHas('error', 'Midtrans tidak merespons, pembayaran QRIS belum dibatalkan. Coba lagi');
        $this->assertNotNull(session('qris_midtrans'));

        $this->statusPutus = true;
        $this->batal()->assertSessionHas('error', 'Midtrans tidak merespons, pembayaran QRIS belum dibatalkan. Coba lagi');
        $this->assertNotNull(session('qris_midtrans'));
    }

    public function test_batal_setelah_gagal_simpan_dicatat_perlu_refund(): void
    {
        $this->tagihanBerjalan();
        $this->lunas();
        $this->susu->update(['stok' => 5]);
        $this->konfirmasi();

        $this->batal()->assertSessionHas('success', 'Pembayaran QRIS dibatalkan');

        $this->assertSame(0, Transaksi::count());
        $this->assertNull(session('qris_midtrans'));
        $this->assertSame(0, $this->jumlahPermintaan('/cancel'));
        Log::shouldHaveReceived('warning')->with('QRIS lunas dibatalkan kasir, perlu refund manual', \Mockery::type('array'))->once();
    }

    // ---------- Kasir tidak terkunci ----------

    public function test_tagihan_tidak_ditemukan_saat_cek_status_dilepas(): void
    {
        $tagihan = $this->tagihanBerjalan();
        $this->statusHttpGagal = 404;

        $this->cekStatus()->assertExactJson([
            'status' => 'tidak_ditemukan',
            'pesan' => 'Tagihan QRIS tidak ditemukan di Midtrans, silakan pilih QRIS lagi',
        ]);

        $this->assertNull(session('qris_midtrans'));
        $this->assertNull(session('metode_pembayaran'));
        $this->assertCount(1, session('keranjang'));
        Log::shouldHaveReceived('warning')->withArgs(fn (string $teks, array $data = []) => $teks === 'Tagihan QRIS tidak ditemukan di Midtrans, tagihan dilepas'
            && $data['order_id'] === $tagihan['order_id'] && $data['total'] === 19000)->once();

        // Keranjang bisa diubah lagi
        $this->tambahAren()->assertSessionMissing('error');
    }

    public function test_tagihan_tidak_ditemukan_saat_konfirmasi_dan_batal_dilepas(): void
    {
        $this->tagihanBerjalan();
        $this->statusHttpGagal = 404;

        $this->konfirmasi()->assertSessionHas('error', 'Tagihan QRIS tidak ditemukan di Midtrans, silakan pilih QRIS lagi');
        $this->assertNull(session('qris_midtrans'));
        $this->assertSame(0, Transaksi::count());

        $this->pilihQRIS();
        $this->batal()->assertSessionHas('warning', 'Tagihan QRIS tidak ditemukan di Midtrans, silakan pilih QRIS lagi');
        $this->assertNull(session('qris_midtrans'));
        $this->assertCount(1, session('keranjang'));
        $this->assertSame(0, $this->jumlahPermintaan('/cancel'));
    }

    #[DataProvider('midtransTidakMenjawab')]
    public function test_batal_melepas_tagihan_lima_menit_setelah_batas_berlaku(string $keadaan): void
    {
        $this->travelTo(now()->setTime(14, 0));
        $tagihan = $this->tagihanBerjalan();
        $keranjang = session('keranjang');

        if ($keadaan === 'tidak merespons') {
            $this->statusPutus = true;
        } else {
            $this->statusHttpGagal = 401;
        }

        // 14:20 tepat = batas berlaku 14:15 + 5 menit: belum boleh dilepas
        $this->travelTo(now()->setTime(14, 20));
        $this->batal()->assertSessionHas('error');
        $this->assertNotNull(session('qris_midtrans'));

        $this->travelTo(now()->setTime(14, 20, 1));
        $this->batal()->assertRedirect(route('transaksi.index'))
            ->assertSessionHas('warning', 'Tagihan QRIS dilepas tanpa jawaban Midtrans. Cek order di dashboard Midtrans');

        $this->assertNull(session('qris_midtrans'));
        $this->assertNull(session('metode_pembayaran'));
        $this->assertSame($keranjang, session('keranjang'));
        $this->assertSame(0, Transaksi::count());
        Log::shouldHaveReceived('warning')->withArgs(fn (string $teks, array $data = []) => $teks === 'Tagihan QRIS dilepas tanpa jawaban Midtrans, cek di dashboard Midtrans'
            && $data['order_id'] === $tagihan['order_id'] && $data['total'] === 19000
            && ! str_contains(json_encode($data), self::KEY_PALSU))->once();
    }

    public static function midtransTidakMenjawab(): array
    {
        return ['tidak merespons' => ['tidak merespons'], 'key ditolak' => ['key ditolak']];
    }

    // ---------- Tampilan (Tahap 2) ----------

    private function dom(string $html): \DOMXPath
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();

        return new \DOMXPath($dom);
    }

    /**
     * Data awal komponen qrisMidtrans. @js mengubah array menjadi JSON.parse('...') dengan
     * tanda kutip di-escape (\u0022), jadi teks JS-nya diurai dulu, baru JSON-nya.
     */
    private function dataKomponen(\DOMXPath $xpath): array
    {
        $xData = $xpath->query('//*[@data-qris-midtrans]')->item(0)->getAttribute('x-data');
        $this->assertSame(1, preg_match("/^qrisMidtrans\\(JSON\\.parse\\('(.*)'\\)\\)$/s", $xData, $bagian));

        return json_decode(json_decode('"'.$bagian[1].'"'), true);
    }

    public function test_layar_qr_midtrans_berisi_semua_bagian(): void
    {
        $this->travelTo(now()->setTime(9, 30));
        $this->tagihanBerjalan();

        // Halaman dibuka ulang saat tagihan berjalan: modal QRIS langsung terbuka
        $html = $this->actingAs($this->kasir)->get(route('transaksi.index'))->assertOk()->getContent();
        $xpath = $this->dom($html);

        $this->assertStringContainsString('bukaBayar: true', $html);
        $this->assertStringContainsString("metodePembayaran: 'QRIS'", $html);

        // Kotak "Mode uji coba" sudah dihapus (keputusan Ridho)
        $this->assertStringNotContainsString('Mode uji coba', $html);

        foreach (['Berlaku sampai 09:45 WIB', 'Total Tagihan',
            'Menunggu pembayaran…', 'Pembayaran diterima, menyimpan transaksi…', 'Salin Tautan QR', 'Tautan QR disalin',
            'Salin tautan QR secara manual', 'Gambar QR gagal dimuat', 'Coba Simpan Lagi'] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
        $this->assertSame('Rp 19.000', trim($xpath->query('//*[@data-total-qris]')->item(0)->textContent));

        // Komponen Alpine menerima URL status dan URL QR; gambar dipasang lewat x-bind (onerror terpasang dulu)
        $this->assertSame([
            'urlStatus' => route('transaksi.qris.status'),
            'urlQr' => self::URL_QR,
            'status' => 'menunggu',
            'pesan' => '',
        ], $this->dataKomponen($xpath));
        $this->assertNotNull($xpath->query('//img[@*[name()="x-bind:src"]="urlQr" and @*[name()="x-on:error"]]')->item(0));
        $this->assertNull($xpath->query('//img[@src]')->item(0));

        // Konfirmasi otomatis lewat form POST + CSRF; Batal lewat form-batal-bayar
        $this->assertNotNull($xpath->query('//*[@data-qris-midtrans]//form[@method="POST" and @action="'.route('transaksi.qris.konfirmasi').'" and @x-ref="formKonfirmasi"]//input[@name="_token"]')->item(0));
        $this->assertNotNull($xpath->query('//*[@data-qris-midtrans]//button[@form="form-batal-bayar" and normalize-space()="Batal"]')->item(0));

        // Tombol konfirmasi manual tidak ada di mode Midtrans
        $this->assertStringNotContainsString('Konfirmasi Pembayaran Diterima', $html);
        $this->assertStringNotContainsString('Silakan scan QRIS di meja', $html);

        // Semua direktif Alpine berada di dalam x-data (pelajaran temuan No 36)
        $this->assertSame(0, $xpath->query('//*[@x-show and not(ancestor-or-self::*[@x-data])]')->length);
        $this->assertStringNotContainsString(self::KEY_PALSU, $html);
    }

    public function test_layar_qr_setelah_gagal_simpan_mulai_dengan_pesan(): void
    {
        $this->tagihanBerjalan();
        $this->lunas();
        $this->susu->update(['stok' => 5]);
        $this->konfirmasi();

        $data = $this->dataKomponen($this->dom($this->actingAs($this->kasir)->get(route('transaksi.index'))->getContent()));

        $this->assertSame('gagal_simpan', $data['status']);
        $this->assertSame('Pembayaran sudah diterima, tetapi stok Susu UHT tidak mencukupi. Tambah stok lalu coba simpan lagi', $data['pesan']);
    }

    public function test_tombol_qris_dinonaktifkan_setelah_diklik_saat_midtrans_aktif(): void
    {
        $this->tambahAren();

        $html = $this->actingAs($this->kasir)->get(route('transaksi.index'))->getContent();
        $submit = $this->dom($html)->query('//form[@id="form-qris"]/@*[name()="x-on:submit"]')->item(0);

        $this->assertStringContainsString('[form=form-qris]', $submit->nodeValue);
        $this->assertStringContainsString('Silakan scan QRIS di meja', $html);
        $this->assertStringNotContainsString('data-qris-midtrans', $html);
    }

    public function test_midtrans_mati_tampilan_qris_tetap_seperti_sebelumnya(): void
    {
        config(['services.midtrans.aktif' => false]);
        $this->tambahAren();
        $this->pilihQRIS();

        $html = $this->actingAs($this->kasir)->get(route('transaksi.index'))->getContent();
        $xpath = $this->dom($html);

        $this->assertStringContainsString('Silakan scan QRIS di meja', $html);
        $this->assertStringContainsString('Konfirmasi Pembayaran Diterima', $html);
        $this->assertSame(0, $xpath->query('//form[@id="form-qris" and @*[name()="x-on:submit"]]')->length);
        foreach (['data-qris-midtrans', 'Mode uji coba', 'Salin Tautan QR', 'qrisMidtrans('] as $teks) {
            $this->assertStringNotContainsString($teks, $html);
        }
    }

    public function test_midtrans_dimatikan_saat_tagihan_berjalan_kembali_ke_manual(): void
    {
        $this->tagihanBerjalan();
        config(['services.midtrans.aktif' => false]);

        $this->tambahAren()->assertSessionMissing('error');
        $this->cekStatus()->assertExactJson(['status' => 'tidak_ada']);
    }
}
