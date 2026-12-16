<?php

namespace Tests\Feature;

use App\Http\Controllers\TransaksiController;
use App\Models\BahanBaku;
use App\Models\DetailTransaksi;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Pengujian fitur Mengelola Transaksi Penjualan (SCP-002), tahap 2:
 * pembayaran Tunai/QRIS, batal, simpan transaksi + kurangi stok, dan struk digital.
 */
class PembayaranTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kasir;

    private BahanBaku $kopi;

    private BahanBaku $susu;

    private BahanBaku $cup;

    private Menu $americano;

    private Menu $aren;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->admin = User::factory()->admin()->create(['nama' => 'Administrator']);
        $this->kasir = User::factory()->kasir()->create(['nama' => 'Kasir Satu']);

        $this->kopi = $this->buatBahan('Biji Kopi', 'gram', 1000);
        $this->susu = $this->buatBahan('Susu UHT', 'ml', 1000);
        $this->cup = $this->buatBahan('Cup 14 oz', 'pcs', 100);

        $kategori = KategoriMenu::create(['nama_kategori' => 'Kopi']);
        $this->americano = $this->buatMenu($kategori, 'Americano', 15000, [
            $this->kopi->id_bahan_baku => 18,
            $this->cup->id_bahan_baku => 1,
        ]);
        $this->aren = $this->buatMenu($kategori, 'Aren Latte', 19000, [
            $this->kopi->id_bahan_baku => 18,
            $this->susu->id_bahan_baku => 8.08,
            $this->cup->id_bahan_baku => 1,
        ]);
    }

    private function buatBahan(string $nama, string $satuan, float $stok): BahanBaku
    {
        return BahanBaku::create([
            'nama_bahan' => $nama,
            'satuan' => $satuan,
            'stok' => $stok,
            'stok_minimum' => 0,
            'harga_beli' => 100,
        ]);
    }

    /**
     * @param  array<int, float>  $resep  [id_bahan_baku => jumlah_bahan]
     */
    private function buatMenu(KategoriMenu $kategori, string $nama, int $harga, array $resep): Menu
    {
        $menu = Menu::create([
            'id_kategori' => $kategori->id_kategori,
            'nama_menu' => $nama,
            'harga' => $harga,
            'status' => 'Aktif',
        ]);

        foreach ($resep as $idBahan => $jumlah) {
            Resep::create(['id_menu' => $menu->id_menu, 'id_bahan_baku' => $idBahan, 'jumlah_bahan' => $jumlah]);
        }

        return $menu;
    }

    private function tambah(Menu $menu, int $jumlah = 1, ?string $catatan = null, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->kasir)
            ->post(route('transaksi.keranjang.tambah', $menu->id_menu), ['jumlah' => $jumlah, 'catatan' => $catatan]);
    }

    private function bayarTunai(mixed $nominal, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->kasir)->post(route('transaksi.tunai'), ['nominal' => $nominal]);
    }

    private function stok(BahanBaku $bahan): string
    {
        return $bahan->fresh()->stok;
    }

    private function dom(string $html): \DOMXPath
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();

        return new \DOMXPath($dom);
    }

    // ---------- Hak akses ----------

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->post(route('transaksi.tunai'), ['nominal' => 20000])->assertRedirect('/login');
        $this->post(route('transaksi.qris'))->assertRedirect('/login');
        $this->post(route('transaksi.qris.konfirmasi'))->assertRedirect('/login');
        $this->post(route('transaksi.batal'))->assertRedirect('/login');
        $this->get(route('transaksi.struk', 1))->assertRedirect('/login');
    }

    public function test_admin_bisa_membayar_dan_membuka_struk(): void
    {
        $this->tambah($this->americano, 1, null, $this->admin);
        $this->bayarTunai(15000, $this->admin)->assertRedirect(route('transaksi.struk', Transaksi::first()->id_transaksi));

        $this->assertSame($this->admin->id_user, Transaksi::first()->id_user);
    }

    // ---------- Tombol Bayar dan modal Pembayaran ----------

    public function test_tombol_bayar_nonaktif_saat_keranjang_kosong(): void
    {
        $html = $this->actingAs($this->kasir)->get(route('transaksi.index'))->getContent();
        $bayar = $this->dom($html)->query('//button[normalize-space()="Bayar"]')->item(0);

        $this->assertTrue($bayar->hasAttribute('disabled'));
        $this->assertStringNotContainsString('judul-pembayaran', $html);
    }

    public function test_modal_pembayaran_berisi_tunai_qris_dan_form_dalam_x_data(): void
    {
        $this->tambah($this->americano, 2);
        $html = $this->actingAs($this->kasir)->get(route('transaksi.index'))->assertOk()->getContent();
        $xpath = $this->dom($html);

        $bayar = $xpath->query('//button[normalize-space()="Bayar"]')->item(0);
        $this->assertFalse($bayar->hasAttribute('disabled'));

        foreach (['Pembayaran', 'Tunai', 'QRIS', 'Uang Diterima', 'Proses Pembayaran', 'Uang kembalian tidak tersedia',
            'Beralih ke QRIS', 'Uang Pas, tidak ada kembalian', 'Silakan scan QRIS di meja', 'Konfirmasi Pembayaran Diterima'] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }

        // Semua direktif Alpine modal berada di dalam elemen ber-x-data (pelajaran temuan No 36)
        $this->assertSame(0, $xpath->query('//*[@x-show and not(ancestor-or-self::*[@x-data])]')->length);
        $this->assertNotNull($xpath->query('//*[@x-data]//button[normalize-space()="Bayar" and @*[name()="x-on:click"]="tampilkanRingkasan()"]')->item(0));

        // Form tunai mengirim field "nominal"; form QRIS dan Batal memakai POST + CSRF
        $this->assertNotNull($xpath->query('//form[@action="'.route('transaksi.tunai').'"]//input[@name="nominal"]')->item(0));
        foreach (['transaksi.qris', 'transaksi.batal', 'transaksi.qris.konfirmasi'] as $route) {
            $this->assertNotNull($xpath->query('//form[@method="POST" and @action="'.route($route).'"]//input[@name="_token"]')->item(0));
        }
    }

    // ---------- Tunai ----------

    public function test_bayar_tunai_menyimpan_transaksi_detail_dan_mengurangi_stok(): void
    {
        $this->tambah($this->aren, 2, 'Kurang gula');
        $this->tambah($this->aren, 1);
        $this->tambah($this->americano, 1);

        $respon = $this->bayarTunai(100000);

        $transaksi = Transaksi::first();
        $respon->assertRedirect(route('transaksi.struk', $transaksi->id_transaksi))
            ->assertSessionHas('success', 'Transaksi berhasil disimpan');

        $this->assertSame(1, Transaksi::count());
        $this->assertSame($this->kasir->id_user, $transaksi->id_user);
        $this->assertSame(72000, $transaksi->total);
        $this->assertSame('Tunai', $transaksi->metode_pembayaran);
        $this->assertNotNull($transaksi->tanggal);

        // Setiap baris keranjang = satu baris detail, dengan catatannya
        $detail = $transaksi->getDetail();
        $this->assertCount(3, $detail);
        $this->assertSame(
            [[$this->aren->id_menu, 2, 19000, 38000, 'Kurang gula'], [$this->aren->id_menu, 1, 19000, 19000, null], [$this->americano->id_menu, 1, 15000, 15000, null]],
            $detail->map(fn (DetailTransaksi $d) => [$d->id_menu, $d->jumlah, $d->harga, $d->subtotal, $d->catatan])->all(),
        );

        // Stok: kopi 4 × 18 = 72, susu 3 × 8,08 = 24,24, cup 4
        $this->assertSame('928.00', $this->stok($this->kopi));
        $this->assertSame('975.76', $this->stok($this->susu));
        $this->assertSame('96.00', $this->stok($this->cup));

        // Keranjang kosong, uang diterima dan kembalian disimpan di session untuk struk
        $this->assertSame([], session('keranjang', []));
        $this->assertSame(['id_transaksi' => $transaksi->id_transaksi, 'nominal_diterima' => 100000, 'kembalian' => 28000], session('struk_terakhir'));
    }

    public function test_bayar_tunai_uang_pas(): void
    {
        $this->tambah($this->americano, 1);
        $this->bayarTunai(15000);

        $this->assertSame(0, session('struk_terakhir')['kembalian']);
        $this->assertSame(1, Transaksi::count());
    }

    public function test_harga_detail_diambil_dari_database_saat_disimpan(): void
    {
        $this->tambah($this->americano, 2);
        $this->americano->update(['harga' => 16000]);

        $this->bayarTunai(32000);

        $detail = DetailTransaksi::first();
        $this->assertSame(16000, $detail->harga);
        $this->assertSame(32000, $detail->subtotal);
        $this->assertSame(32000, Transaksi::first()->total);
    }

    public function test_uang_kurang_ditolak_dengan_selisih(): void
    {
        $this->tambah($this->aren, 1);

        $this->bayarTunai(15000)
            ->assertRedirect(route('transaksi.index'))
            ->assertSessionHasErrors(['nominal' => 'Uang kurang Rp 4.000']);

        $this->assertSame(0, Transaksi::count());
        $this->assertSame('1000.00', $this->stok($this->kopi));
        $this->assertCount(1, session('keranjang'));
    }

    public static function nominalTidakValid(): array
    {
        return [
            'kosong' => [''],
            'huruf' => ['abc'],
            'desimal' => ['15000.5'],
            'negatif' => ['-1'],
            'melebihi batas' => ['4294967296'],
        ];
    }

    #[DataProvider('nominalTidakValid')]
    public function test_nominal_tidak_valid_ditolak(string $nominal): void
    {
        $this->tambah($this->americano, 1);

        $this->bayarTunai($nominal)->assertSessionHasErrors(['nominal' => 'Nominal uang harus berupa angka']);
        $this->assertSame(0, Transaksi::count());
    }

    public function test_error_nominal_membuka_lagi_modal_tunai(): void
    {
        $this->tambah($this->aren, 1);
        $this->bayarTunai(1000);

        $html = $this->actingAs($this->kasir)->get(route('transaksi.index'))->getContent();

        $this->assertStringContainsString('bukaBayar: true', $html);
        $this->assertStringContainsString("metodePembayaran: 'Tunai'", $html);
        $this->assertStringContainsString('Uang kurang Rp 18.000', $html);
    }

    public function test_keranjang_kosong_ditolak(): void
    {
        $this->bayarTunai(10000)
            ->assertRedirect(route('transaksi.index'))
            ->assertSessionHas('error', 'Keranjang masih kosong');

        $this->actingAs($this->kasir)->post(route('transaksi.qris'))
            ->assertSessionHas('error', 'Keranjang masih kosong');

        $this->assertSame(0, Transaksi::count());
    }

    // ---------- Validasi ulang stok dan rollback ----------

    public function test_stok_habis_sebelum_bayar_membatalkan_semua(): void
    {
        $this->tambah($this->americano, 1);
        $this->tambah($this->aren, 2);

        // Stok susu turun setelah keranjang diisi (mis. dipakai kasir lain)
        $this->susu->update(['stok' => 10]);

        $this->bayarTunai(100000)
            ->assertRedirect(route('transaksi.index'))
            ->assertSessionHas('error', 'Stok Susu UHT tidak mencukupi');

        $this->assertSame(0, Transaksi::count());
        $this->assertSame(0, DetailTransaksi::count());
        $this->assertSame('1000.00', $this->stok($this->kopi));
        $this->assertSame('100.00', $this->stok($this->cup));
        $this->assertCount(2, session('keranjang'));
    }

    public function test_stok_dihitung_dari_semua_baris_menu_yang_sama(): void
    {
        $this->tambah($this->americano, 2, 'Panas');
        $this->tambah($this->americano, 2, 'Dingin');
        $this->cup->update(['stok' => 3]);

        $this->bayarTunai(60000)->assertSessionHas('error', 'Stok Cup 14 oz tidak mencukupi');
        $this->assertSame(0, Transaksi::count());
    }

    public function test_stok_tepat_habis_boleh_disimpan_dan_menjadi_nol(): void
    {
        $this->cup->update(['stok' => 2]);
        $this->tambah($this->americano, 2);

        $this->bayarTunai(30000)->assertSessionHasNoErrors();

        $this->assertSame('0.00', $this->stok($this->cup));
    }

    public function test_menu_menjadi_hidden_sebelum_bayar_ditolak(): void
    {
        $this->tambah($this->americano, 1);
        $this->americano->setStatus('Hidden');

        $this->bayarTunai(15000)->assertRedirect(route('transaksi.index'));
        $this->assertSame(0, Transaksi::count());

        // Halaman POS membuang menu itu dan memberi tahu kasir
        $this->actingAs($this->kasir)->get(route('transaksi.index'))->assertSee('Menu Americano tidak tersedia');
    }

    // ---------- QRIS ----------

    public function test_proses_qris_menandai_menunggu_konfirmasi(): void
    {
        $this->tambah($this->americano, 1);

        $this->actingAs($this->kasir)->post(route('transaksi.qris'))->assertRedirect(route('transaksi.index'));
        $this->assertSame('QRIS', session('metode_pembayaran'));
        $this->assertSame(0, Transaksi::count());

        $html = $this->actingAs($this->kasir)->get(route('transaksi.index'))->getContent();
        $this->assertStringContainsString('bukaBayar: true', $html);
        $this->assertStringContainsString("metodePembayaran: 'QRIS'", $html);
    }

    public function test_konfirmasi_qris_menyimpan_transaksi(): void
    {
        $this->tambah($this->aren, 1);
        $this->actingAs($this->kasir)->post(route('transaksi.qris'));

        $respon = $this->actingAs($this->kasir)->post(route('transaksi.qris.konfirmasi'));

        $transaksi = Transaksi::first();
        $respon->assertRedirect(route('transaksi.struk', $transaksi->id_transaksi))
            ->assertSessionHas('success', 'Transaksi berhasil disimpan');
        $this->assertSame('QRIS', $transaksi->metode_pembayaran);
        $this->assertSame(19000, $transaksi->total);
        $this->assertSame('982.00', $this->stok($this->kopi));
        $this->assertNull(session('metode_pembayaran'));
        $this->assertSame([], session('keranjang', []));
    }

    public function test_konfirmasi_qris_tanpa_memilih_qris_ditolak(): void
    {
        $this->tambah($this->americano, 1);

        $this->actingAs($this->kasir)->post(route('transaksi.qris.konfirmasi'))
            ->assertRedirect(route('transaksi.index'))
            ->assertSessionHas('error', 'Metode pembayaran wajib dipilih');

        $this->assertSame(0, Transaksi::count());
    }

    public function test_tanda_qris_hilang_saat_keranjang_berubah(): void
    {
        $this->tambah($this->americano, 1);
        $this->actingAs($this->kasir)->post(route('transaksi.qris'));

        $this->tambah($this->aren, 1);

        $this->assertNull(session('metode_pembayaran'));
        $this->actingAs($this->kasir)->post(route('transaksi.qris.konfirmasi'))
            ->assertSessionHas('error', 'Metode pembayaran wajib dipilih');
        $this->assertSame(0, Transaksi::count());
    }

    public function test_tanda_qris_hilang_saat_jumlah_diubah_atau_baris_dihapus(): void
    {
        $this->tambah($this->americano, 2);
        $kunci = array_key_first(session('keranjang'));

        $this->actingAs($this->kasir)->post(route('transaksi.qris'));
        $this->actingAs($this->kasir)->patch(route('transaksi.keranjang.ubah', $kunci), ['aksi' => 'kurang']);
        $this->assertNull(session('metode_pembayaran'));

        $this->actingAs($this->kasir)->post(route('transaksi.qris'));
        $this->actingAs($this->kasir)->delete(route('transaksi.keranjang.hapus', $kunci));
        $this->assertNull(session('metode_pembayaran'));
    }

    // ---------- Batal ----------

    public function test_batal_kembali_ke_pos_dan_keranjang_tetap(): void
    {
        $this->tambah($this->americano, 1);
        $this->actingAs($this->kasir)->post(route('transaksi.qris'));

        $this->actingAs($this->kasir)->post(route('transaksi.batal'))->assertRedirect(route('transaksi.index'));

        $this->assertNull(session('metode_pembayaran'));
        $this->assertCount(1, session('keranjang'));
        $this->assertSame(0, Transaksi::count());
        $this->assertSame('1000.00', $this->stok($this->kopi));
    }

    // ---------- Struk ----------

    public function test_struk_tunai_terakhir_menampilkan_semua_data(): void
    {
        $this->tambah($this->aren, 2, 'Kurang gula');
        $this->bayarTunai(50000);
        $transaksi = Transaksi::first();

        $this->actingAs($this->kasir)->get(route('transaksi.struk', $transaksi->id_transaksi))
            ->assertOk()
            ->assertSee('Transaksi berhasil disimpan')
            ->assertSeeInOrder([
                'Spera Coffee', 'Tambak Boyo, Condong Catur', '#'.$transaksi->id_transaksi,
                $transaksi->tanggal->format('d/m/Y H:i'), 'Kasir Satu',
                'Aren Latte', 'Rp 38.000', '2 × Rp 19.000', 'Catatan: Kurang gula',
                'Rp 38.000', 'Tunai', 'Uang Diterima', 'Rp 50.000', 'Kembalian', 'Rp 12.000',
            ])
            ->assertSee('Transaksi Baru')
            ->assertSee(route('transaksi.index'))
            ->assertDontSee('Cetak');
    }

    public function test_struk_qris_tanpa_uang_diterima_dan_kembalian(): void
    {
        $this->tambah($this->americano, 1);
        $this->actingAs($this->kasir)->post(route('transaksi.qris'));
        $this->actingAs($this->kasir)->post(route('transaksi.qris.konfirmasi'));

        $this->actingAs($this->kasir)->get(route('transaksi.struk', Transaksi::first()->id_transaksi))
            ->assertOk()
            ->assertSee('QRIS')
            ->assertDontSee('Uang Diterima')
            ->assertDontSee('Kembalian');
    }

    public function test_struk_lama_bisa_dibuka_kasir_dan_admin_tanpa_uang_diterima(): void
    {
        $this->tambah($this->americano, 1);
        $this->bayarTunai(20000);
        $lama = Transaksi::first();

        $this->tambah($this->americano, 1);
        $this->bayarTunai(15000);

        foreach ([$this->kasir, $this->admin] as $user) {
            $this->actingAs($user)->get(route('transaksi.struk', $lama->id_transaksi))
                ->assertOk()
                ->assertSee('#'.$lama->id_transaksi)
                ->assertSee('Tunai')
                ->assertDontSee('Uang Diterima')
                ->assertDontSee('Kembalian');
        }
    }

    public function test_struk_yang_tidak_ada_menghasilkan_404(): void
    {
        $this->actingAs($this->kasir)->get(route('transaksi.struk', 999))->assertNotFound();
        $this->actingAs($this->kasir)->get('/transaksi/abc/struk')->assertNotFound();
    }

    public function test_catatan_html_di_struk_ter_escape(): void
    {
        $this->tambah($this->americano, 1, '<b>tebal</b>');
        $this->bayarTunai(15000);

        $this->actingAs($this->kasir)->get(route('transaksi.struk', Transaksi::first()->id_transaksi))
            ->assertSee('&lt;b&gt;tebal&lt;/b&gt;', false)
            ->assertDontSee('<b>tebal</b>', false);
    }

    public function test_struk_tidak_menampilkan_peringatan_stok_menipis(): void
    {
        $this->cup->update(['stok' => 2, 'stok_minimum' => 5]);
        $this->tambah($this->americano, 1);

        $this->bayarTunai(15000)->assertSessionMissing('warning');
    }

    // ---------- Basis path simpanTransaksi() ----------

    // Jalur 1: metode di session bukan Tunai/QRIS → 422, tidak ada yang tersimpan.
    // Tidak bisa dicapai lewat route (prosesTunai selalu mengisi Tunai, konfirmasiQRIS mengecek QRIS),
    // jadi method privat dipanggil langsung lewat ReflectionMethod.
    public function test_simpan_transaksi_tanpa_metode_valid_ditolak(): void
    {
        $this->tambah($this->americano, 1);
        session()->put('metode_pembayaran', 'Transfer');

        $simpanTransaksi = new \ReflectionMethod(TransaksiController::class, 'simpanTransaksi');

        try {
            $simpanTransaksi->invoke(app(TransaksiController::class));
            $this->fail('simpanTransaksi() seharusnya menolak metode yang tidak valid');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }

        $this->assertSame(0, Transaksi::count());
        $this->assertSame('1000.00', $this->stok($this->kopi));
        $this->assertCount(1, session('keranjang'));
    }

    // ---------- Model ----------

    public function test_kurangi_stok_tidak_membuat_stok_minus_karena_divalidasi_ulang(): void
    {
        $this->kopi->update(['stok' => 17.99]);
        $this->tambah($this->americano, 1)->assertSessionHas('error', 'Stok Biji Kopi tidak mencukupi');

        $this->bayarTunai(15000)->assertSessionHas('error', 'Keranjang masih kosong');
        $this->assertSame('17.99', $this->stok($this->kopi));
    }
}
