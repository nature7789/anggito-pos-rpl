<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pengujian fitur Mengelola Transaksi Penjualan (SCP-002), tahap 1:
 * halaman POS, label "Habis", dan keranjang.
 */
class TransaksiTest extends TestCase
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

        $this->americano = $this->buatMenu('Americano', 15000, [$this->kopi->id_bahan_baku => 18, $this->cup->id_bahan_baku => 1]);
        $this->aren = $this->buatMenu('Aren Latte', 18000, [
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

    // Test batas 99 butuh stok di atas 100 porsi, supaya yang menolak adalah batas jumlah, bukan stok
    private function stokCukupUntukSeratusAmericano(): void
    {
        $this->kopi->update(['stok' => 2000]);
        $this->cup->update(['stok' => 200]);
    }

    /**
     * @param  array<int, float>  $resep  [id_bahan_baku => jumlah_bahan]
     */
    private function buatMenu(string $nama, int $harga, array $resep = [], string $status = 'Aktif'): Menu
    {
        $kategori = KategoriMenu::firstOrCreate(['nama_kategori' => 'Kopi']);
        $menu = Menu::create([
            'id_kategori' => $kategori->id_kategori,
            'nama_menu' => $nama,
            'harga' => $harga,
            'gambar' => null,
            'status' => $status,
        ]);

        foreach ($resep as $idBahan => $jumlah) {
            Resep::create(['id_menu' => $menu->id_menu, 'id_bahan_baku' => $idBahan, 'jumlah_bahan' => $jumlah]);
        }

        return $menu;
    }

    private function tambah(Menu $menu, mixed $jumlah = 1, ?string $catatan = null, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->kasir)
            ->post(route('transaksi.keranjang.tambah', $menu->id_menu), [
                'id_menu' => $menu->id_menu,
                'jumlah' => $jumlah,
                'catatan' => $catatan,
            ]);
    }

    /**
     * Isi keranjang di session tanpa kunci: [[id_menu, jumlah, catatan], ...] sesuai urutan masuk.
     */
    private function barisKeranjang(): array
    {
        return array_values(session('keranjang', []));
    }

    /**
     * Kunci baris keranjang untuk menu + catatan tertentu (dibaca dari session).
     */
    private function kunci(Menu $menu, ?string $catatan = null): string
    {
        foreach (session('keranjang', []) as $kunci => $baris) {
            if ($baris['id_menu'] === $menu->id_menu && $baris['catatan'] === $catatan) {
                return $kunci;
            }
        }

        $this->fail("Baris {$menu->nama_menu} tidak ada di keranjang");
    }

    private function ubah(string $kunci, string $aksi): TestResponse
    {
        return $this->actingAs($this->kasir)->patch(route('transaksi.keranjang.ubah', $kunci), ['aksi' => $aksi]);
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
        $this->get(route('transaksi.index'))->assertRedirect('/login');
        $this->post(route('transaksi.keranjang.tambah', $this->americano->id_menu), ['jumlah' => 1])->assertRedirect('/login');
        $this->patch(route('transaksi.keranjang.ubah', '1-abcdef12'), ['aksi' => 'tambah'])->assertRedirect('/login');
        $this->delete(route('transaksi.keranjang.hapus', '1-abcdef12'))->assertRedirect('/login');
    }

    public function test_kasir_dan_admin_bisa_membuka_halaman_transaksi(): void
    {
        foreach ([$this->kasir, $this->admin] as $user) {
            $this->actingAs($user)->get(route('transaksi.index'))
                ->assertOk()
                ->assertSee('Transaksi Penjualan');
        }
    }

    public function test_sidebar_dan_dashboard_memiliki_tautan_transaksi(): void
    {
        $this->actingAs($this->kasir)->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSee(route('transaksi.index'))
            ->assertSee('Transaksi Penjualan');

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('transaksi.index'))
            ->assertSee('Transaksi Penjualan');
    }

    // ---------- Grid menu dan label Habis ----------

    public function test_grid_hanya_menampilkan_menu_aktif_dengan_harga(): void
    {
        $this->buatMenu('Menu Rahasia', 20000, [$this->kopi->id_bahan_baku => 18], 'Hidden');

        $this->actingAs($this->kasir)->get(route('transaksi.index'))
            ->assertOk()
            ->assertSeeInOrder(['Americano', 'Rp 15.000', 'Aren Latte', 'Rp 18.000'])
            ->assertDontSee('Menu Rahasia')
            ->assertSee('Keranjang masih kosong')
            ->assertSee('Bayar');
    }

    public function test_menu_tanpa_resep_dan_menu_stok_kurang_diberi_label_habis(): void
    {
        $this->buatMenu('Menu Baru', 10000);
        $this->susu->update(['stok' => 8]); // Aren Latte butuh 8.08 ml

        $xpath = $this->dom($this->actingAs($this->kasir)->get(route('transaksi.index'))->getContent());

        $this->assertNotNull($xpath->query('//button[@aria-label="Menu Baru habis" and @disabled]')->item(0));
        $this->assertNotNull($xpath->query('//button[@aria-label="Aren Latte habis" and @disabled]')->item(0));
        $this->assertSame('Habis', trim($xpath->query('//button[@aria-label="Aren Latte habis"]//span[contains(@class,"rounded-full")]')->item(0)?->textContent ?? ''));

        $americano = $xpath->query('//button[@aria-label="Tambah Americano"]')->item(0);
        $this->assertNotNull($americano);
        $this->assertFalse($americano->hasAttribute('disabled'));
    }

    public function test_menu_menjadi_habis_ketika_keranjang_menghabiskan_stok(): void
    {
        $this->kopi->update(['stok' => 36]); // cukup untuk 2 porsi

        $this->tambah($this->americano, 1);
        $xpath = $this->dom($this->actingAs($this->kasir)->get(route('transaksi.index'))->getContent());
        $this->assertNotNull($xpath->query('//button[@aria-label="Tambah Aren Latte"]')->item(0));

        $this->tambah($this->americano, 1);
        $xpath = $this->dom($this->actingAs($this->kasir)->get(route('transaksi.index'))->getContent());
        // Biji Kopi dipakai kedua menu, jadi keduanya habis
        $this->assertNotNull($xpath->query('//button[@aria-label="Americano habis"]')->item(0));
        $this->assertNotNull($xpath->query('//button[@aria-label="Aren Latte habis"]')->item(0));
    }

    public function test_kartu_menu_dan_modal_tambah_berada_dalam_scope_alpine(): void
    {
        $xpath = $this->dom($this->actingAs($this->kasir)->get(route('transaksi.index'))->getContent());

        $kartu = $xpath->query('//button[@aria-label="Tambah Americano"]')->item(0);
        $data = json_decode($kartu->getAttribute('data-menu'), true);
        $this->assertSame(route('transaksi.keranjang.tambah', $this->americano->id_menu), $data['action']);
        $this->assertSame('Rp 15.000', $data['harga']);
        $this->assertGreaterThan(0, $xpath->query('ancestor::*[@x-data]', $kartu)->length);

        $form = $xpath->query('//div[@aria-labelledby="judul-tambah-pesanan"]//form')->item(0);
        $this->assertNotNull($form);
        $this->assertGreaterThan(0, $xpath->query('ancestor::*[@x-data]', $form)->length);
        $this->assertSame(1, $xpath->query('.//input[@name="_token"]', $form)->length);
        $this->assertSame(1, $xpath->query('.//input[@name="jumlah"]', $form)->length);
        $this->assertSame('100', $xpath->query('.//input[@name="catatan"]', $form)->item(0)?->getAttribute('maxlength'));
        $this->assertStringContainsString('Tambah Pesanan', $form->textContent);
    }

    // ---------- Tambah ke keranjang ----------

    public function test_tambah_ke_keranjang_menyimpan_item_dan_menghitung_total(): void
    {
        $this->tambah($this->americano, 2, 'kurang gula')->assertRedirect(route('transaksi.index'));
        $this->assertSame([['id_menu' => $this->americano->id_menu, 'jumlah' => 2, 'catatan' => 'kurang gula']], $this->barisKeranjang());

        $this->tambah($this->aren, 1);

        $this->actingAs($this->kasir)->get(route('transaksi.index'))
            ->assertOk()
            ->assertDontSee('Keranjang masih kosong')
            ->assertSeeInOrder(['Americano', 'Catatan: kurang gula', 'Rp 30.000', '2', '× Rp 15.000'])
            ->assertSeeInOrder(['Aren Latte', 'Rp 18.000', '1', '× Rp 18.000'])
            ->assertSeeInOrder(['Total', 'Rp 48.000']);
    }

    public function test_menu_dan_catatan_sama_digabung_catatan_berbeda_jadi_baris_terpisah(): void
    {
        // Contoh pemilik: 2 Aren Latte "kurang gula" + 1 Aren Latte "less ice" = 2 baris
        $this->tambah($this->aren, 2, 'kurang gula');
        $this->tambah($this->aren, 1, 'less ice');
        $this->tambah($this->aren, 1, 'kurang gula');

        $this->assertSame([
            ['id_menu' => $this->aren->id_menu, 'jumlah' => 3, 'catatan' => 'kurang gula'],
            ['id_menu' => $this->aren->id_menu, 'jumlah' => 1, 'catatan' => 'less ice'],
        ], $this->barisKeranjang());

        $this->actingAs($this->kasir)->get(route('transaksi.index'))
            ->assertSeeInOrder(['Catatan: kurang gula', 'Rp 54.000', 'Catatan: less ice', 'Rp 18.000', 'Total', 'Rp 72.000']);
    }

    public function test_tanpa_catatan_digabung_dan_terpisah_dari_baris_bercatatan(): void
    {
        $this->tambah($this->americano, 1);
        $this->tambah($this->americano, 2, '   ');
        $this->tambah($this->americano, 1, 'tanpa es');

        $this->assertSame([
            ['id_menu' => $this->americano->id_menu, 'jumlah' => 3, 'catatan' => null],
            ['id_menu' => $this->americano->id_menu, 'jumlah' => 1, 'catatan' => 'tanpa es'],
        ], $this->barisKeranjang());
    }

    public function test_catatan_dibandingkan_tanpa_spasi_tepi_dan_huruf_besar_kecil(): void
    {
        $this->tambah($this->aren, 1, 'Kurang gula');
        $this->tambah($this->aren, 1, '  kurang GULA ');

        // Digabung; teks yang ditampilkan adalah yang pertama diketik
        $this->assertSame([['id_menu' => $this->aren->id_menu, 'jumlah' => 2, 'catatan' => 'Kurang gula']], $this->barisKeranjang());
        // Teks catatan tidak ikut di kunci (tidak muncul di URL)
        $this->assertMatchesRegularExpression('/^\d+-[a-f0-9]{8}$/', $this->kunci($this->aren, 'Kurang gula'));
    }

    public function test_tambah_ke_keranjang_tidak_mengubah_stok(): void
    {
        $this->tambah($this->aren, 3);

        $this->assertSame('1000.00', $this->kopi->fresh()->stok);
        $this->assertSame('1000.00', $this->susu->fresh()->stok);
        $this->assertDatabaseCount('transaksi', 0);
    }

    public static function jumlahTidakValid(): array
    {
        return [
            'kosong' => ['', 'Jumlah minimal 1'],
            'nol' => [0, 'Jumlah minimal 1'],
            'negatif' => [-1, 'Jumlah minimal 1'],
            'huruf' => ['abc', 'Jumlah minimal 1'],
            'pecahan' => ['1.5', 'Jumlah minimal 1'],
            'lebih dari 99' => [100, 'Jumlah maksimal 99'],
        ];
    }

    #[DataProvider('jumlahTidakValid')]
    public function test_jumlah_tidak_valid_ditolak(mixed $jumlah, string $pesan): void
    {
        $this->tambah($this->americano, $jumlah)
            ->assertRedirect(route('transaksi.index'))
            ->assertSessionHasErrors(['jumlah' => $pesan]);

        $this->assertSame([], session('keranjang', []));
    }

    public function test_gabungan_jumlah_lebih_dari_99_ditolak(): void
    {
        $this->tambah($this->americano, 50);
        $this->tambah($this->americano, 50)->assertSessionHasErrors(['jumlah' => 'Jumlah maksimal 99']);

        $this->assertSame(50, $this->barisKeranjang()[0]['jumlah']);
    }

    public function test_batas_99_berlaku_per_baris(): void
    {
        $this->stokCukupUntukSeratusAmericano();

        $this->tambah($this->americano, 99, 'kurang gula')->assertSessionHasNoErrors();
        $this->tambah($this->americano, 1, 'tanpa es')->assertSessionHasNoErrors();

        $this->assertSame([99, 1], array_column($this->barisKeranjang(), 'jumlah'));
    }

    public function test_catatan_lebih_dari_100_karakter_ditolak(): void
    {
        $this->tambah($this->americano, 1, str_repeat('a', 101))
            ->assertSessionHasErrors(['catatan' => 'Catatan maksimal 100 karakter']);

        $this->tambah($this->americano, 1, str_repeat('a', 100))->assertSessionHasNoErrors();
    }

    public function test_validasi_gagal_membuka_kembali_modal_tambah(): void
    {
        $this->tambah($this->americano, 0);

        $this->actingAs($this->kasir)->get(route('transaksi.index'))
            ->assertOk()
            ->assertSee('bukaTambah: true', false)
            ->assertSee('Jumlah minimal 1');
    }

    // ---------- Validasi stok ----------

    public function test_stok_tidak_cukup_ditolak_dengan_nama_bahan(): void
    {
        $this->kopi->update(['stok' => 30]);

        $this->tambah($this->americano, 1)->assertSessionHasNoErrors();
        $this->tambah($this->americano, 1)
            ->assertRedirect(route('transaksi.index'))
            ->assertSessionHas('error', 'Stok Biji Kopi tidak mencukupi');

        $this->assertSame(1, $this->barisKeranjang()[0]['jumlah']);
    }

    public function test_validasi_stok_menghitung_semua_baris_menu_yang_sama(): void
    {
        $this->kopi->update(['stok' => 54]); // cukup untuk 3 Americano

        $this->tambah($this->americano, 2, 'kurang gula');
        $this->tambah($this->americano, 1, 'tanpa es')->assertSessionMissing('error');
        $this->tambah($this->americano, 1, 'panas')->assertSessionHas('error', 'Stok Biji Kopi tidak mencukupi');

        $this->assertCount(2, $this->barisKeranjang());

        $xpath = $this->dom($this->actingAs($this->kasir)->get(route('transaksi.index'))->getContent());
        $this->assertNotNull($xpath->query('//button[@aria-label="Americano habis"]')->item(0));
    }

    public function test_validasi_stok_memperhitungkan_bahan_yang_dipakai_menu_lain(): void
    {
        $this->kopi->update(['stok' => 30]);

        $this->tambah($this->americano, 1);
        $this->tambah($this->aren, 1)->assertSessionHas('error', 'Stok Biji Kopi tidak mencukupi');

        $this->assertSame([$this->americano->id_menu], array_column($this->barisKeranjang(), 'id_menu'));
    }

    public function test_takaran_desimal_dihitung_tepat(): void
    {
        $this->susu->update(['stok' => 24.24]); // tepat 3 × 8.08

        $this->tambah($this->aren, 3)->assertSessionMissing('error');
        $this->tambah($this->aren, 1)->assertSessionHas('error', 'Stok Susu UHT tidak mencukupi');
    }

    public function test_menu_tanpa_resep_ditolak(): void
    {
        $menu = $this->buatMenu('Menu Baru', 10000);

        $this->tambah($menu, 1)->assertSessionHas('error', 'Menu Menu Baru belum memiliki resep');
        $this->assertSame([], session('keranjang', []));
    }

    public function test_menu_hidden_atau_tidak_ada_tidak_bisa_ditambahkan(): void
    {
        $hidden = $this->buatMenu('Menu Rahasia', 20000, [$this->kopi->id_bahan_baku => 18], 'Hidden');

        $this->tambah($hidden, 1)->assertSessionHas('error', 'Menu Menu Rahasia tidak tersedia');
        $this->actingAs($this->kasir)->post(route('transaksi.keranjang.tambah', 999), ['jumlah' => 1])->assertNotFound();
        $this->actingAs($this->kasir)->post('/transaksi/keranjang/abc', ['jumlah' => 1])->assertNotFound();
    }

    public function test_menu_di_keranjang_yang_menjadi_hidden_dibuang_dengan_peringatan(): void
    {
        $this->tambah($this->americano, 1);
        $this->tambah($this->aren, 1, 'kurang gula');
        $this->tambah($this->aren, 1, 'less ice');
        $this->aren->update(['status' => 'Hidden']);

        // Semua baris Aren Latte dibuang, dengan satu peringatan
        $this->actingAs($this->kasir)->get(route('transaksi.index'))
            ->assertOk()
            ->assertSee('Menu Aren Latte tidak tersedia')
            ->assertSeeInOrder(['Total', 'Rp 15.000']);

        $this->assertSame([$this->americano->id_menu], array_column($this->barisKeranjang(), 'id_menu'));
    }

    public function test_session_keranjang_format_lama_diabaikan(): void
    {
        // Bentuk lama (Tahap 1): [id_menu => [jumlah, catatan]] tanpa id_menu
        $this->actingAs($this->kasir)
            ->withSession(['keranjang' => [$this->americano->id_menu => ['jumlah' => 1, 'catatan' => null]]])
            ->get(route('transaksi.index'))
            ->assertOk()
            ->assertSee('Keranjang masih kosong');
    }

    // ---------- Tombol + / − ----------

    public function test_tombol_tambah_menambah_satu(): void
    {
        $this->tambah($this->aren, 1, 'kurang gula');

        $this->ubah($this->kunci($this->aren, 'kurang gula'), 'tambah')->assertRedirect(route('transaksi.index'));

        $this->assertSame(2, $this->barisKeranjang()[0]['jumlah']);
    }

    public function test_tombol_tambah_ditolak_jika_stok_kurang(): void
    {
        $this->kopi->update(['stok' => 36]); // cukup untuk 2 porsi kopi

        $this->tambah($this->aren, 1, 'kurang gula');
        $this->tambah($this->aren, 1, 'less ice');

        $this->ubah($this->kunci($this->aren, 'less ice'), 'tambah')
            ->assertSessionHas('error', 'Stok Biji Kopi tidak mencukupi');

        $this->assertSame([1, 1], array_column($this->barisKeranjang(), 'jumlah'));
    }

    public function test_tombol_tambah_ditolak_di_jumlah_99(): void
    {
        $this->stokCukupUntukSeratusAmericano();

        $this->tambah($this->americano, 99);

        $this->ubah($this->kunci($this->americano), 'tambah')->assertSessionHas('error', 'Jumlah maksimal 99');

        $this->assertSame(99, $this->barisKeranjang()[0]['jumlah']);
    }

    public function test_tombol_kurang_mengurangi_satu_dan_tidak_pernah_di_bawah_satu(): void
    {
        $this->tambah($this->americano, 2);
        $kunci = $this->kunci($this->americano);

        $this->ubah($kunci, 'kurang')->assertRedirect(route('transaksi.index'));
        $this->assertSame(1, $this->barisKeranjang()[0]['jumlah']);

        // Di jumlah 1 server tidak mengubah apa pun; hapus hanya lewat konfirmasi
        $this->ubah($kunci, 'kurang')->assertRedirect(route('transaksi.index'));
        $this->assertSame(1, $this->barisKeranjang()[0]['jumlah']);
    }

    public function test_ubah_jumlah_aksi_atau_kunci_tidak_valid_ditolak(): void
    {
        $this->tambah($this->americano, 1);
        $kunci = $this->kunci($this->americano);

        $this->ubah($kunci, 'hapus')->assertStatus(422);
        $this->ubah($this->americano->id_menu.'-00000000', 'tambah')->assertNotFound();
        $this->actingAs($this->kasir)->patch('/transaksi/keranjang/abc', ['aksi' => 'tambah'])->assertNotFound();

        $this->assertSame(1, $this->barisKeranjang()[0]['jumlah']);
    }

    // ---------- Hapus dari keranjang ----------

    public function test_hapus_dari_keranjang_hanya_menghapus_baris_itu(): void
    {
        $this->tambah($this->aren, 2, 'kurang gula');
        $this->tambah($this->aren, 1, 'less ice');

        $this->actingAs($this->kasir)
            ->delete(route('transaksi.keranjang.hapus', $this->kunci($this->aren, 'kurang gula')))
            ->assertRedirect(route('transaksi.index'));

        $this->assertSame([['id_menu' => $this->aren->id_menu, 'jumlah' => 1, 'catatan' => 'less ice']], $this->barisKeranjang());
    }

    public function test_hapus_baris_yang_tidak_ada_404(): void
    {
        $this->actingAs($this->kasir)->delete(route('transaksi.keranjang.hapus', '1-abcdef12'))->assertNotFound();
        // Format lama (idMenu saja) cocok dengan path route POST tambah, jadi DELETE ditolak 405
        $this->actingAs($this->kasir)->delete('/transaksi/keranjang/'.$this->americano->id_menu)->assertStatus(405);
        $this->assertSame([], $this->barisKeranjang());
    }

    public function test_tombol_baris_keranjang_dan_konfirmasi_hapus(): void
    {
        $this->tambah($this->aren, 2, 'kurang gula');
        $this->tambah($this->americano, 1);
        $kunciAren = $this->kunci($this->aren, 'kurang gula');
        $kunciAmericano = $this->kunci($this->americano);

        $xpath = $this->dom($this->actingAs($this->kasir)->get(route('transaksi.index'))->getContent());

        // Jumlah > 1: tombol − adalah form PATCH aksi=kurang
        $kurangAren = $xpath->query('//button[@aria-label="Kurangi jumlah Aren Latte"]')->item(0);
        $form = $xpath->query('ancestor::form', $kurangAren)->item(0);
        $this->assertSame(route('transaksi.keranjang.ubah', $kunciAren), $form->getAttribute('action'));
        $this->assertSame('PATCH', $xpath->query('.//input[@name="_method"]', $form)->item(0)?->getAttribute('value'));
        $this->assertSame('kurang', $xpath->query('.//input[@name="aksi"]', $form)->item(0)?->getAttribute('value'));
        $this->assertSame(1, $xpath->query('.//input[@name="_token"]', $form)->length);

        // Tombol + : form PATCH aksi=tambah
        $tambahAren = $xpath->query('//button[@aria-label="Tambah jumlah Aren Latte"]')->item(0);
        $form = $xpath->query('ancestor::form', $tambahAren)->item(0);
        $this->assertSame('tambah', $xpath->query('.//input[@name="aksi"]', $form)->item(0)?->getAttribute('value'));

        // Jumlah 1: tombol − membuka konfirmasi, bukan form
        $kurangAmericano = $xpath->query('//button[@aria-label="Kurangi jumlah Americano"]')->item(0);
        $this->assertSame(0, $xpath->query('ancestor::form', $kurangAmericano)->length);
        $this->assertSame(route('transaksi.keranjang.hapus', $kunciAmericano), $kurangAmericano->getAttribute('data-action'));
        $this->assertSame('Hapus Americano dari keranjang?', $kurangAmericano->getAttribute('data-pesan'));

        // Tombol Hapus selalu membuka konfirmasi
        $hapusAren = $xpath->query('//button[@aria-label="Hapus Aren Latte dari keranjang"]')->item(0);
        $this->assertSame(0, $xpath->query('ancestor::form', $hapusAren)->length);
        $this->assertSame(route('transaksi.keranjang.hapus', $kunciAren), $hapusAren->getAttribute('data-action'));
        $this->assertSame('Hapus Aren Latte dari keranjang?', $hapusAren->getAttribute('data-pesan'));

        foreach ([$kurangAmericano, $hapusAren] as $tombol) {
            $this->assertStringContainsString('pesan: $el.dataset.pesan', $tombol->getAttribute('x-on:click'));
            $this->assertGreaterThan(0, $xpath->query('ancestor::*[@x-data]', $tombol)->length);
        }

        // Modal konfirmasi: judul "Hapus dari Keranjang", form DELETE
        $modal = $xpath->query('//div[@aria-labelledby="judul-modal-hapus"]')->item(0);
        $this->assertStringContainsString('Hapus dari Keranjang', $modal->textContent);
        $formModal = $xpath->query('.//form', $modal)->item(0);
        $this->assertSame('DELETE', $xpath->query('.//input[@name="_method"]', $formModal)->item(0)?->getAttribute('value'));
    }

    public function test_pesan_konfirmasi_dengan_nama_menu_berisi_html_tampil_sebagai_teks(): void
    {
        $menu = $this->buatMenu('<b>Kopi</b> Tebal', 15000, [$this->kopi->id_bahan_baku => 18]);
        $this->tambah($menu, 1);

        $response = $this->actingAs($this->kasir)->get(route('transaksi.index'))->assertOk();
        $xpath = $this->dom($response->getContent());

        // Di HTML, nama menu ter-escape di atribut data-pesan
        $response->assertDontSee('data-pesan="Hapus <b>Kopi</b> Tebal', false);
        $response->assertSee('data-pesan="Hapus &lt;b&gt;Kopi&lt;/b&gt; Tebal dari keranjang?"', false);

        $tombol = $xpath->query('//button[@aria-label="Hapus <b>Kopi</b> Tebal dari keranjang"]')->item(0);
        $this->assertSame('Hapus <b>Kopi</b> Tebal dari keranjang?', $tombol->getAttribute('data-pesan'));

        // Modal menampilkan pesan dengan x-text (teks), tidak ada x-html
        $pesanModal = $xpath->query('//div[@aria-labelledby="judul-modal-hapus"]//p[@x-text="pesan"]')->item(0);
        $this->assertNotNull($pesanModal);
        $this->assertSame(0, $xpath->query('//*[@x-html]')->length);
    }

    public function test_nama_menu_dan_catatan_di_keranjang_ter_escape(): void
    {
        $this->tambah($this->americano, 1, '<script>alert(1)</script>');

        $this->actingAs($this->kasir)->get(route('transaksi.index'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
