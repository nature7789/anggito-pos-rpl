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
 * Pengujian fitur Mengelola Data Bahan Baku & Resep (SCP-004, bagian Mapping Resep).
 */
class ResepTest extends TestCase
{
    use RefreshDatabase;

    private const PESAN_TAKARAN = 'Takaran harus berupa angka positif';

    private const PESAN_BAHAN = 'Bahan baku tidak ditemukan';

    private User $admin;

    private User $kasir;

    private Menu $menu;

    private BahanBaku $kopi;

    private BahanBaku $susu;

    private BahanBaku $cup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->admin = User::factory()->admin()->create(['nama' => 'Administrator']);
        $this->kasir = User::factory()->kasir()->create();

        $this->menu = $this->buatMenu('Aren Latte');
        $this->kopi = $this->buatBahan('Biji Kopi', 'gram');
        $this->susu = $this->buatBahan('Susu UHT', 'ml');
        $this->cup = $this->buatBahan('Cup 14 oz', 'pcs');
    }

    private function buatMenu(string $nama, string $status = 'Aktif'): Menu
    {
        $kategori = KategoriMenu::firstOrCreate(['nama_kategori' => 'Kopi']);

        return Menu::create([
            'id_kategori' => $kategori->id_kategori,
            'nama_menu' => $nama,
            'harga' => 15000,
            'gambar' => null,
            'status' => $status,
        ]);
    }

    private function buatBahan(string $nama, string $satuan): BahanBaku
    {
        return BahanBaku::create([
            'nama_bahan' => $nama,
            'satuan' => $satuan,
            'stok' => 1000,
            'stok_minimum' => 100,
            'harga_beli' => 100,
        ]);
    }

    private function buatResep(Menu $menu, BahanBaku $bahan, float $takaran): Resep
    {
        return Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan_baku' => $bahan->id_bahan_baku,
            'jumlah_bahan' => $takaran,
        ]);
    }

    private function baris(BahanBaku|int|string $bahan, mixed $takaran): array
    {
        return [
            'id_bahan_baku' => $bahan instanceof BahanBaku ? $bahan->id_bahan_baku : $bahan,
            'jumlah_bahan' => $takaran,
        ];
    }

    private function kirimSimpan(array $daftarBaris, ?Menu $menu = null): TestResponse
    {
        $menu ??= $this->menu;

        return $this->actingAs($this->admin)
            ->from(route('resep.create', $menu->id_menu))
            ->post(route('resep.store'), ['id_menu' => $menu->id_menu, 'resep' => $daftarBaris]);
    }

    private function kirimUbah(array $daftarBaris, ?Menu $menu = null): TestResponse
    {
        $menu ??= $this->menu;

        return $this->actingAs($this->admin)
            ->from(route('resep.create', $menu->id_menu))
            ->put(route('resep.update', $menu->id_menu), ['resep' => $daftarBaris]);
    }

    /**
     * Potongan data baris sebagaimana ditulis @js() di x-data form, untuk dicari di HTML.
     * @js() menulis JSON.parse('...'): JSON dikodekan dua kali, tanda kutip menjadi ".
     */
    private function dataBarisDiHtml(array $data): string
    {
        $flags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
        $potongan = substr(json_encode($data, $flags), 1, -1);

        return substr(json_encode($potongan, $flags), 1, -1);
    }

    /**
     * Takaran resep satu menu dalam bentuk [id_bahan_baku => jumlah_bahan].
     */
    private function takaranMenu(Menu $menu): array
    {
        return Resep::where('id_menu', $menu->id_menu)->pluck('jumlah_bahan', 'id_bahan_baku')->all();
    }

    // ---------- Hak akses ----------

    public function test_tamu_diarahkan_ke_login(): void
    {
        $id = $this->menu->id_menu;

        $this->get(route('resep.index'))->assertRedirect('/login');
        $this->get(route('resep.create', $id))->assertRedirect('/login');
        $this->post(route('resep.store'), ['id_menu' => $id])->assertRedirect('/login');
        $this->put(route('resep.update', $id))->assertRedirect('/login');
        $this->delete(route('resep.destroy', $id))->assertRedirect('/login');
    }

    public function test_kasir_mendapat_403_di_semua_halaman_resep(): void
    {
        $id = $this->menu->id_menu;
        $this->actingAs($this->kasir);

        $this->get(route('resep.index'))->assertForbidden();
        $this->get(route('resep.create', $id))->assertForbidden();
        $this->post(route('resep.store'), ['id_menu' => $id, 'resep' => [$this->baris($this->kopi, 18)]])->assertForbidden();
        $this->put(route('resep.update', $id), ['resep' => [$this->baris($this->kopi, 18)]])->assertForbidden();
        $this->delete(route('resep.destroy', $id))->assertForbidden();

        $this->assertDatabaseCount('resep', 0);
    }

    // ---------- Halaman Mapping Resep ----------

    public function test_halaman_mapping_resep_memisahkan_menu_tanpa_resep_dan_resep_tersimpan(): void
    {
        $this->buatResep($this->menu, $this->kopi, 18);
        $this->buatResep($this->menu, $this->susu, 8.08);
        $this->buatMenu('Americano');
        $this->buatMenu('Menu Rahasia', 'Hidden');

        $this->actingAs($this->admin)->get(route('resep.index'))
            ->assertOk()
            ->assertSee('Mapping Resep')
            ->assertSeeInOrder([
                'Menu Belum Memiliki Resep', 'Americano', 'Menu Rahasia', 'Hidden', 'Buat Resep',
                'Resep Tersimpan', 'Aren Latte', 'Biji Kopi', '18 gram', 'Susu UHT', '8,08 ml',
            ])
            ->assertSee('Yakin ingin menghapus resep menu ini?');
    }

    public function test_halaman_mapping_resep_kosong(): void
    {
        $this->menu->delete();

        $this->actingAs($this->admin)->get(route('resep.index'))
            ->assertOk()
            ->assertSee('Semua menu sudah memiliki resep')
            ->assertSee('Belum ada resep');
    }

    public function test_halaman_bahan_baku_memiliki_tombol_mapping_resep(): void
    {
        $this->actingAs($this->admin)->get(route('bahan-baku.index'))
            ->assertOk()
            ->assertSee('Mapping Resep')
            ->assertSee(route('resep.index'));
    }

    public function test_tombol_hapus_resep_berada_dalam_scope_alpine(): void
    {
        $this->buatResep($this->menu, $this->kopi, 18);

        $html = $this->actingAs($this->admin)->get(route('resep.index'))->assertOk()->getContent();

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        $tombolHapus = $xpath->query('//button[@aria-label="Hapus resep Aren Latte"]')->item(0);
        $this->assertNotNull($tombolHapus);
        $this->assertSame(route('resep.destroy', $this->menu->id_menu), $tombolHapus->getAttribute('data-action'));
        $this->assertStringContainsString("\$dispatch('buka-modal-hapus'", $dom->saveHTML($tombolHapus));
        $this->assertGreaterThan(0, $xpath->query('ancestor::*[@x-data]', $tombolHapus)->length);

        $tombolUbah = $xpath->query('//a[@aria-label="Ubah resep Aren Latte"]')->item(0);
        $this->assertSame(route('resep.create', $this->menu->id_menu), $tombolUbah?->getAttribute('href'));

        $modalHapus = $xpath->query('//div[@aria-labelledby="judul-modal-hapus"]//form')->item(0);
        $this->assertSame('DELETE', $xpath->query('.//input[@name="_method"]', $modalHapus)->item(0)?->getAttribute('value'));
    }

    // ---------- Form resep ----------

    public function test_form_buat_resep_untuk_menu_tanpa_resep(): void
    {
        $html = $this->actingAs($this->admin)->get(route('resep.create', $this->menu->id_menu))
            ->assertOk()
            ->assertSee('Buat Resep')
            ->assertSee('Aren Latte')
            ->assertSee('Simpan Resep')
            ->assertSee('Tambah Bahan')
            ->assertSee('Pilih bahan baku')
            ->getContent();

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        $form = $xpath->query('//form[.//button[@type="submit" and contains(., "Simpan Resep")]]')->item(0);
        $this->assertNotNull($form);
        $this->assertSame(route('resep.store'), $form->getAttribute('action'));
        $this->assertTrue($form->hasAttribute('x-data'));
        $this->assertSame(1, $xpath->query('.//input[@name="_token"]', $form)->length);
        $this->assertSame((string) $this->menu->id_menu, $xpath->query('.//input[@name="id_menu"]', $form)->item(0)?->getAttribute('value'));
        $this->assertSame(0, $xpath->query('.//input[@name="_method"]', $form)->length);
    }

    public function test_form_ubah_resep_terisi_resep_tersimpan(): void
    {
        $this->buatResep($this->menu, $this->kopi, 18);
        $this->buatResep($this->menu, $this->susu, 8.08);

        $this->actingAs($this->admin)->get(route('resep.create', $this->menu->id_menu))
            ->assertOk()
            ->assertSee('Ubah Resep')
            ->assertSee('action="'.route('resep.update', $this->menu->id_menu).'"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee($this->dataBarisDiHtml(['id_bahan_baku' => (string) $this->kopi->id_bahan_baku, 'jumlah_bahan' => '18']), false)
            ->assertSee($this->dataBarisDiHtml(['id_bahan_baku' => (string) $this->susu->id_bahan_baku, 'jumlah_bahan' => '8.08']), false);
    }

    public function test_form_resep_menu_tidak_ada_404(): void
    {
        $this->actingAs($this->admin)->get(route('resep.create', 999))->assertNotFound();
        $this->actingAs($this->admin)->get('/admin/resep/create/abc')->assertNotFound();
    }

    // ---------- Simpan resep ----------

    public function test_simpan_resep_berhasil(): void
    {
        $this->kirimSimpan([
            $this->baris($this->kopi, '18'),
            $this->baris($this->susu, '8.08'),
            $this->baris($this->cup, '1'),
        ])
            ->assertRedirect(route('resep.index'))
            ->assertSessionHas('success', 'Resep berhasil disimpan');

        $this->assertDatabaseCount('resep', 3);
        $this->assertEquals([
            $this->kopi->id_bahan_baku => '18.00',
            $this->susu->id_bahan_baku => '8.08',
            $this->cup->id_bahan_baku => '1.00',
        ], $this->takaranMenu($this->menu));
    }

    public function test_simpan_resep_menampilkan_toast_dan_menu_pindah_ke_resep_tersimpan(): void
    {
        $this->kirimSimpan([$this->baris($this->kopi, '18')]);

        $this->actingAs($this->admin)->get(route('resep.index'))
            ->assertSee('Resep berhasil disimpan')
            ->assertSee('Semua menu sudah memiliki resep')
            ->assertSeeInOrder(['Resep Tersimpan', 'Aren Latte', 'Biji Kopi', '18 gram']);
    }

    public function test_simpan_untuk_menu_yang_sudah_punya_resep_diperlakukan_sebagai_ubah(): void
    {
        $this->buatResep($this->menu, $this->kopi, 18);

        $this->kirimSimpan([$this->baris($this->susu, '30')])
            ->assertRedirect(route('resep.index'))
            ->assertSessionHas('success', 'Resep berhasil diupdate');

        $this->assertEquals([$this->susu->id_bahan_baku => '30.00'], $this->takaranMenu($this->menu));
    }

    public function test_simpan_resep_untuk_menu_tidak_ada_404(): void
    {
        $this->actingAs($this->admin)
            ->post(route('resep.store'), ['id_menu' => 999, 'resep' => [$this->baris($this->kopi, '18')]])
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->post(route('resep.store'), ['resep' => [$this->baris($this->kopi, '18')]])
            ->assertNotFound();

        $this->assertDatabaseCount('resep', 0);
    }

    public function test_resep_tanpa_baris_ditolak(): void
    {
        $this->actingAs($this->admin)
            ->from(route('resep.create', $this->menu->id_menu))
            ->post(route('resep.store'), ['id_menu' => $this->menu->id_menu])
            ->assertRedirect(route('resep.create', $this->menu->id_menu))
            ->assertSessionHasErrors(['resep' => 'Resep minimal berisi satu bahan baku']);

        $this->kirimSimpan([])
            ->assertSessionHasErrors(['resep' => 'Resep minimal berisi satu bahan baku']);

        $this->assertDatabaseCount('resep', 0);
    }

    public static function takaranTidakValid(): array
    {
        return [
            'kosong' => [''],
            'nol' => ['0'],
            'negatif' => ['-5'],
            'huruf' => ['abc'],
            'tiga desimal' => ['1.555'],
            'koma' => ['1,5'],
            'terlalu besar' => ['100000000'],
            'array' => [['18']],
        ];
    }

    #[DataProvider('takaranTidakValid')]
    public function test_takaran_tidak_valid_ditolak(mixed $takaran): void
    {
        $this->kirimSimpan([
            $this->baris($this->kopi, '18'),
            $this->baris($this->susu, $takaran),
        ])
            ->assertRedirect(route('resep.create', $this->menu->id_menu))
            ->assertSessionHasErrors(['resep.1.jumlah_bahan' => self::PESAN_TAKARAN])
            ->assertSessionDoesntHaveErrors('resep.0.jumlah_bahan');

        $this->assertDatabaseCount('resep', 0);
    }

    public function test_takaran_batas_valid_diterima(): void
    {
        $this->kirimSimpan([
            $this->baris($this->kopi, '0.01'),
            $this->baris($this->susu, '99999999.99'),
        ])->assertSessionHasNoErrors();

        $this->assertEquals([
            $this->kopi->id_bahan_baku => '0.01',
            $this->susu->id_bahan_baku => '99999999.99',
        ], $this->takaranMenu($this->menu));
    }

    public function test_bahan_baku_tidak_ditemukan_ditolak(): void
    {
        $this->kirimSimpan([
            $this->baris(9999, '18'),
            $this->baris('', '5'),
            $this->baris('abc', '5'),
        ])->assertSessionHasErrors([
            'resep.0.id_bahan_baku' => self::PESAN_BAHAN,
            'resep.1.id_bahan_baku' => self::PESAN_BAHAN,
            'resep.2.id_bahan_baku' => self::PESAN_BAHAN,
        ]);

        $this->assertDatabaseCount('resep', 0);
    }

    public function test_bahan_baku_ganda_dalam_satu_resep_ditolak(): void
    {
        $this->kirimSimpan([
            $this->baris($this->kopi, '18'),
            $this->baris($this->kopi, '10'),
        ])->assertSessionHasErrors(['resep.1.id_bahan_baku' => 'Bahan baku sudah ada di resep menu ini']);

        $this->assertDatabaseCount('resep', 0);
    }

    public function test_validasi_gagal_mengisi_ulang_form_dengan_input_lama_dan_pesan_error(): void
    {
        $this->kirimSimpan([
            $this->baris($this->kopi, '18'),
            $this->baris($this->susu, '-1'),
        ]);

        $this->actingAs($this->admin)->get(route('resep.create', $this->menu->id_menu))
            ->assertOk()
            ->assertSee('Buat Resep')
            ->assertSee($this->dataBarisDiHtml(['id_bahan_baku' => (string) $this->susu->id_bahan_baku, 'jumlah_bahan' => '-1']), false)
            ->assertSee($this->dataBarisDiHtml(['errorTakaran' => self::PESAN_TAKARAN]), false);
    }

    // ---------- Ubah resep ----------

    public function test_ubah_resep_mengubah_menambah_dan_menghapus_baris(): void
    {
        $resepKopi = $this->buatResep($this->menu, $this->kopi, 18);
        $this->buatResep($this->menu, $this->susu, 34);

        $this->kirimUbah([
            $this->baris($this->kopi, '20'),
            $this->baris($this->cup, '1'),
        ])
            ->assertRedirect(route('resep.index'))
            ->assertSessionHas('success', 'Resep berhasil diupdate');

        $this->assertEquals([
            $this->kopi->id_bahan_baku => '20.00',
            $this->cup->id_bahan_baku => '1.00',
        ], $this->takaranMenu($this->menu));

        // Baris lama diubah di tempat, bukan dihapus lalu dibuat ulang
        $this->assertDatabaseHas('resep', ['id_resep' => $resepKopi->id_resep, 'jumlah_bahan' => 20]);
    }

    public function test_ubah_resep_tidak_menyentuh_resep_menu_lain(): void
    {
        $americano = $this->buatMenu('Americano');
        $this->buatResep($americano, $this->kopi, 18);
        $this->buatResep($this->menu, $this->kopi, 18);

        $this->kirimUbah([$this->baris($this->susu, '34')]);

        $this->assertEquals([$this->kopi->id_bahan_baku => '18.00'], $this->takaranMenu($americano));
        $this->assertEquals([$this->susu->id_bahan_baku => '34.00'], $this->takaranMenu($this->menu));
    }

    public function test_ubah_resep_gagal_validasi_tidak_mengubah_data(): void
    {
        $this->buatResep($this->menu, $this->kopi, 18);

        $this->kirimUbah([$this->baris($this->kopi, '0')])
            ->assertRedirect(route('resep.create', $this->menu->id_menu))
            ->assertSessionHasErrors(['resep.0.jumlah_bahan' => self::PESAN_TAKARAN]);

        $this->kirimUbah([])
            ->assertSessionHasErrors(['resep' => 'Resep minimal berisi satu bahan baku']);

        $this->assertEquals([$this->kopi->id_bahan_baku => '18.00'], $this->takaranMenu($this->menu));
    }

    public function test_ubah_resep_menu_tidak_ada_404(): void
    {
        $this->actingAs($this->admin)
            ->put(route('resep.update', 999), ['resep' => [$this->baris($this->kopi, '18')]])
            ->assertNotFound();
    }

    // ---------- Hapus resep ----------

    public function test_hapus_resep_menghapus_semua_baris_menu(): void
    {
        $americano = $this->buatMenu('Americano');
        $this->buatResep($americano, $this->kopi, 18);
        $this->buatResep($this->menu, $this->kopi, 18);
        $this->buatResep($this->menu, $this->susu, 34);

        $this->actingAs($this->admin)
            ->delete(route('resep.destroy', $this->menu->id_menu))
            ->assertRedirect(route('resep.index'))
            ->assertSessionHas('success', 'Resep berhasil dihapus');

        $this->assertSame([], $this->takaranMenu($this->menu));
        $this->assertCount(1, $this->takaranMenu($americano));
        // Menu dan bahan baku tidak ikut terhapus
        $this->assertDatabaseHas('menu', ['id_menu' => $this->menu->id_menu]);
        $this->assertDatabaseCount('bahan_baku', 3);
    }

    public function test_menu_kembali_ke_daftar_tanpa_resep_setelah_resep_dihapus(): void
    {
        $this->buatResep($this->menu, $this->kopi, 18);

        $this->actingAs($this->admin)
            ->followingRedirects()
            ->delete(route('resep.destroy', $this->menu->id_menu))
            ->assertOk()
            ->assertSee('Resep berhasil dihapus')
            ->assertSeeInOrder(['Menu Belum Memiliki Resep', 'Aren Latte', 'Resep Tersimpan', 'Belum ada resep']);
    }

    public function test_hapus_resep_yang_tidak_ada_404(): void
    {
        $this->actingAs($this->admin)->delete(route('resep.destroy', $this->menu->id_menu))->assertNotFound();
        $this->actingAs($this->admin)->delete(route('resep.destroy', 999))->assertNotFound();
    }

    public function test_bahan_baku_bisa_dihapus_setelah_resepnya_dihapus(): void
    {
        $this->buatResep($this->menu, $this->kopi, 18);
        $this->actingAs($this->admin);

        $this->delete(route('bahan-baku.destroy', $this->kopi->id_bahan_baku))->assertSessionHas('warning');
        $this->delete(route('resep.destroy', $this->menu->id_menu));
        $this->delete(route('bahan-baku.destroy', $this->kopi->id_bahan_baku))
            ->assertSessionHas('success', 'Bahan baku berhasil dihapus');

        $this->assertDatabaseMissing('bahan_baku', ['id_bahan_baku' => $this->kopi->id_bahan_baku]);
    }
}
