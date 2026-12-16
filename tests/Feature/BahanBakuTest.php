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
 * Pengujian fitur Mengelola Data Bahan Baku (SCP-004, bagian bahan baku).
 */
class BahanBakuTest extends TestCase
{
    use RefreshDatabase;

    private const PESAN_SIMPAN = 'Data bahan baku berhasil disimpan';

    private const PESAN_STOK = 'Stok harus berupa angka positif';

    private const PESAN_HARGA = 'Harga beli harus berupa angka positif';

    private User $admin;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->admin = User::factory()->admin()->create(['nama' => 'Administrator']);
        $this->kasir = User::factory()->kasir()->create();
    }

    private function buatBahan(array $data = []): BahanBaku
    {
        return BahanBaku::create(array_merge([
            'nama_bahan' => 'Biji Kopi Arabika',
            'satuan' => 'gram',
            'stok' => 1000,
            'stok_minimum' => 250,
            'harga_beli' => 150,
        ], $data));
    }

    private function dataValid(array $ganti = []): array
    {
        return array_merge([
            'nama_bahan' => 'Susu UHT',
            'satuan' => 'ml',
            'stok' => 5000,
            'stok_minimum' => 1000,
            'harga_beli' => 18,
        ], $ganti);
    }

    private function kirimTambah(array $data): TestResponse
    {
        return $this->actingAs($this->admin)
            ->from(route('bahan-baku.index'))
            ->post(route('bahan-baku.store'), $data);
    }

    private function kirimUbah(BahanBaku $bahan, array $data): TestResponse
    {
        return $this->actingAs($this->admin)
            ->from(route('bahan-baku.index'))
            ->put(route('bahan-baku.update', $bahan->id_bahan_baku), $data);
    }

    /**
     * Membuat resep yang memakai bahan baku untuk menu bernama $namaMenu.
     */
    private function pakaiDiResep(BahanBaku $bahan, string $namaMenu, string $status = 'Aktif'): void
    {
        $kategori = KategoriMenu::firstOrCreate(['nama_kategori' => 'Kopi']);
        $menu = Menu::create([
            'id_kategori' => $kategori->id_kategori,
            'nama_menu' => $namaMenu,
            'harga' => 15000,
            'gambar' => null,
            'status' => $status,
        ]);

        Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan_baku' => $bahan->id_bahan_baku,
            'jumlah_bahan' => 18,
        ]);
    }

    // ---------- Hak akses ----------

    public function test_tamu_diarahkan_ke_login(): void
    {
        $bahan = $this->buatBahan();

        $this->get(route('bahan-baku.index'))->assertRedirect('/login');
        $this->post(route('bahan-baku.store'), $this->dataValid())->assertRedirect('/login');
        $this->put(route('bahan-baku.update', $bahan->id_bahan_baku), $this->dataValid())->assertRedirect('/login');
        $this->delete(route('bahan-baku.destroy', $bahan->id_bahan_baku))->assertRedirect('/login');
    }

    public function test_kasir_mendapat_403_di_semua_halaman_bahan_baku(): void
    {
        $bahan = $this->buatBahan();
        $this->actingAs($this->kasir);

        $this->get(route('bahan-baku.index'))->assertForbidden();
        $this->post(route('bahan-baku.store'), $this->dataValid())->assertForbidden();
        $this->put(route('bahan-baku.update', $bahan->id_bahan_baku), $this->dataValid())->assertForbidden();
        $this->delete(route('bahan-baku.destroy', $bahan->id_bahan_baku))->assertForbidden();

        $this->assertDatabaseCount('bahan_baku', 1);
    }

    // ---------- Daftar bahan baku ----------

    public function test_daftar_menampilkan_bahan_baku_beserta_stok(): void
    {
        $this->buatBahan();
        $this->buatBahan(['nama_bahan' => 'Sirup Vanilla', 'satuan' => 'ml', 'stok' => 12.5, 'stok_minimum' => 5, 'harga_beli' => 120]);

        $this->actingAs($this->admin)->get(route('bahan-baku.index'))
            ->assertOk()
            ->assertSee('Kelola Data Bahan Baku &amp; Resep', false)
            ->assertSee('Tambah Bahan Baku')
            ->assertSeeInOrder(['Biji Kopi Arabika', 'Sirup Vanilla'])
            ->assertSee('1.000')
            ->assertSee('12,5')
            ->assertSee('Rp 150')
            ->assertSee('Yakin ingin menghapus bahan baku ini?');
    }

    public function test_bahan_dengan_stok_kurang_atau_sama_dengan_minimum_ditandai_menipis(): void
    {
        $this->buatBahan(['nama_bahan' => 'Gula Aren Cair', 'stok' => 300, 'stok_minimum' => 300]);

        $this->actingAs($this->admin)->get(route('bahan-baku.index'))
            ->assertSee('Menipis')
            ->assertSee('bg-warning-soft/60', false);
    }

    public function test_bahan_dengan_stok_cukup_tidak_ditandai_menipis(): void
    {
        $this->buatBahan(['stok' => 1000, 'stok_minimum' => 250]);

        $this->actingAs($this->admin)->get(route('bahan-baku.index'))
            ->assertDontSee('Menipis')
            ->assertDontSee('bg-warning-soft/60', false);
    }

    public function test_daftar_kosong_menampilkan_belum_ada_bahan_baku(): void
    {
        $this->actingAs($this->admin)->get(route('bahan-baku.index'))
            ->assertOk()
            ->assertSee('Belum ada bahan baku');
    }

    public function test_sidebar_dan_dashboard_admin_menampilkan_tautan_bahan_baku(): void
    {
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertSee(route('bahan-baku.index'), false)
            ->assertSee('Kelola Data Bahan Baku &amp; Resep', false);
    }

    public function test_tombol_ubah_hapus_dan_form_berada_dalam_scope_alpine(): void
    {
        $bahan = $this->buatBahan();

        $html = $this->actingAs($this->admin)->get(route('bahan-baku.index'))->assertOk()->getContent();

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        // Tombol Ubah membawa data bahan dan membuka form di dalam x-data
        $tombolUbah = $xpath->query('//button[@aria-label="Ubah Biji Kopi Arabika"]')->item(0);
        $this->assertNotNull($tombolUbah);
        $dataBahan = json_decode($tombolUbah->getAttribute('data-bahan'), true);
        $this->assertSame(route('bahan-baku.update', $bahan->id_bahan_baku), $dataBahan['action']);
        $this->assertSame('gram', $dataBahan['satuan']);
        $this->assertGreaterThan(0, $xpath->query('ancestor::*[@x-data]', $tombolUbah)->length);

        // Tombol Hapus mengirim event ke modal konfirmasi
        $tombolHapus = $xpath->query('//button[@aria-label="Hapus Biji Kopi Arabika"]')->item(0);
        $this->assertNotNull($tombolHapus);
        $this->assertSame(route('bahan-baku.destroy', $bahan->id_bahan_baku), $tombolHapus->getAttribute('data-action'));
        $this->assertStringContainsString("\$dispatch('buka-modal-hapus'", $dom->saveHTML($tombolHapus));
        $this->assertGreaterThan(0, $xpath->query('ancestor::*[@x-data]', $tombolHapus)->length);

        // Form tambah/ubah berada di dalam x-data yang sama dan memakai CSRF
        $form = $xpath->query('//div[@aria-labelledby="judul-form-bahan"]//form')->item(0);
        $this->assertNotNull($form);
        $this->assertGreaterThan(0, $xpath->query('ancestor::*[@x-data]', $form)->length);
        $this->assertSame(1, $xpath->query('.//input[@name="_token"]', $form)->length);

        // Modal hapus: form DELETE
        $modalHapus = $xpath->query('//div[@aria-labelledby="judul-modal-hapus"]//form')->item(0);
        $this->assertSame('DELETE', $xpath->query('.//input[@name="_method"]', $modalHapus)->item(0)?->getAttribute('value'));
    }

    // ---------- Tambah bahan baku ----------

    public function test_nama_bahan_berisi_kode_html_tampil_sebagai_teks(): void
    {
        $nama = '<script>alert(1)</script>';

        $this->kirimTambah($this->dataValid(['nama_bahan' => $nama, 'stok' => 10, 'stok_minimum' => 100]))
            ->assertSessionHas('warning', "Stok {$nama} menipis, segera belanja!");

        // Daftar dan toast peringatan menampilkan nama sebagai teks, bukan tag HTML
        $this->actingAs($this->admin)->get(route('bahan-baku.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee($nama, false);
    }

    public function test_tambah_bahan_baku_berhasil(): void
    {
        $this->kirimTambah($this->dataValid())
            ->assertRedirect(route('bahan-baku.index'))
            ->assertSessionHas('success', self::PESAN_SIMPAN)
            ->assertSessionMissing('warning');

        $this->assertDatabaseHas('bahan_baku', [
            'nama_bahan' => 'Susu UHT',
            'satuan' => 'ml',
            'stok' => 5000,
            'stok_minimum' => 1000,
            'harga_beli' => 18,
        ]);
    }

    public function test_tambah_bahan_dengan_stok_di_bawah_minimum_menampilkan_peringatan_menipis(): void
    {
        $this->kirimTambah($this->dataValid(['stok' => 500, 'stok_minimum' => 1000]))
            ->assertRedirect(route('bahan-baku.index'))
            ->assertSessionHas('success', self::PESAN_SIMPAN)
            ->assertSessionHas('warning', 'Stok Susu UHT menipis, segera belanja!');
    }

    public function test_stok_sama_dengan_minimum_dianggap_menipis(): void
    {
        $this->kirimTambah($this->dataValid(['stok' => 1000, 'stok_minimum' => 1000]))
            ->assertSessionHas('warning', 'Stok Susu UHT menipis, segera belanja!');
    }

    public function test_peringatan_menipis_dan_notifikasi_sukses_tampil_sebagai_toast(): void
    {
        $this->actingAs($this->admin)->followingRedirects()
            ->from(route('bahan-baku.index'))
            ->post(route('bahan-baku.store'), $this->dataValid(['stok' => 0]))
            ->assertSee(self::PESAN_SIMPAN)
            ->assertSee('Stok Susu UHT menipis, segera belanja!')
            ->assertSee('data-toast="sukses"', false)
            ->assertSee('data-toast="peringatan"', false);
    }

    public function test_stok_nol_dan_dua_angka_desimal_diterima(): void
    {
        $this->kirimTambah($this->dataValid(['stok' => 0, 'stok_minimum' => 12.25]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bahan_baku', ['nama_bahan' => 'Susu UHT', 'stok' => 0, 'stok_minimum' => 12.25]);
    }

    public static function dataTidakValid(): array
    {
        return [
            'nama kosong' => ['nama_bahan', '', 'Nama bahan wajib diisi'],
            'nama lebih dari 50 karakter' => ['nama_bahan', str_repeat('a', 51), 'Nama bahan maksimal 50 karakter'],
            'satuan kosong' => ['satuan', '', 'Satuan wajib dipilih'],
            'satuan di luar pilihan' => ['satuan', 'kg', 'Satuan wajib dipilih'],
            'stok kosong' => ['stok', '', self::PESAN_STOK],
            'stok negatif' => ['stok', -1, self::PESAN_STOK],
            'stok huruf' => ['stok', 'banyak', self::PESAN_STOK],
            'stok tiga angka desimal' => ['stok', 1.255, self::PESAN_STOK],
            'stok melebihi batas kolom' => ['stok', 100000000, self::PESAN_STOK],
            'stok minimum kosong' => ['stok_minimum', '', self::PESAN_STOK],
            'stok minimum negatif' => ['stok_minimum', -5, self::PESAN_STOK],
            'harga beli kosong' => ['harga_beli', '', self::PESAN_HARGA],
            'harga beli nol' => ['harga_beli', 0, self::PESAN_HARGA],
            'harga beli negatif' => ['harga_beli', -100, self::PESAN_HARGA],
            'harga beli desimal' => ['harga_beli', 12.5, self::PESAN_HARGA],
            'harga beli huruf' => ['harga_beli', 'mahal', self::PESAN_HARGA],
            'harga beli melebihi batas kolom' => ['harga_beli', 4294967296, self::PESAN_HARGA],
        ];
    }

    #[DataProvider('dataTidakValid')]
    public function test_tambah_bahan_dengan_input_tidak_valid_ditolak(string $field, mixed $nilai, string $pesan): void
    {
        $this->kirimTambah($this->dataValid([$field => $nilai]))
            ->assertRedirect(route('bahan-baku.index'))
            ->assertSessionHasErrors([$field => $pesan]);

        $this->assertDatabaseCount('bahan_baku', 0);
    }

    public function test_nama_bahan_yang_sudah_ada_ditolak(): void
    {
        $this->buatBahan(['nama_bahan' => 'Susu UHT']);

        $this->kirimTambah($this->dataValid())
            ->assertSessionHasErrors(['nama_bahan' => 'Nama bahan sudah digunakan']);

        $this->assertDatabaseCount('bahan_baku', 1);
    }

    public function test_validasi_gagal_membuka_kembali_form_tambah_dengan_isian_lama(): void
    {
        $this->actingAs($this->admin)->followingRedirects()
            ->from(route('bahan-baku.index'))
            ->post(route('bahan-baku.store'), $this->dataValid(['stok' => -1]))
            ->assertSee('bukaForm: true', false)
            ->assertSee('modeUbah: false', false)
            ->assertSee('Susu UHT')
            ->assertSee(self::PESAN_STOK);
    }

    // ---------- Ubah bahan baku ----------

    public function test_ubah_bahan_baku_berhasil_termasuk_restock(): void
    {
        $bahan = $this->buatBahan(['stok' => 100]);

        $this->kirimUbah($bahan, [
            'nama_bahan' => 'Biji Kopi Arabika',
            'satuan' => 'gram',
            'stok' => 2100.5,
            'stok_minimum' => 250,
            'harga_beli' => 160,
        ])
            ->assertRedirect(route('bahan-baku.index'))
            ->assertSessionHas('success', self::PESAN_SIMPAN)
            ->assertSessionMissing('warning');

        $bahan->refresh();
        $this->assertSame('2100.50', $bahan->stok);
        $this->assertSame(160, $bahan->harga_beli);
    }

    public function test_ubah_stok_menjadi_di_bawah_minimum_menampilkan_peringatan(): void
    {
        $bahan = $this->buatBahan();

        $this->kirimUbah($bahan, [
            'nama_bahan' => 'Biji Kopi Arabika',
            'satuan' => 'gram',
            'stok' => 200,
            'stok_minimum' => 250,
            'harga_beli' => 150,
        ])->assertSessionHas('warning', 'Stok Biji Kopi Arabika menipis, segera belanja!');
    }

    public function test_ubah_boleh_memakai_nama_sendiri_tetapi_tidak_nama_bahan_lain(): void
    {
        $bahan = $this->buatBahan();
        $this->buatBahan(['nama_bahan' => 'Susu UHT', 'satuan' => 'ml']);

        $data = ['satuan' => 'gram', 'stok' => 1000, 'stok_minimum' => 250, 'harga_beli' => 150];

        $this->kirimUbah($bahan, ['nama_bahan' => 'Biji Kopi Arabika'] + $data)->assertSessionHasNoErrors();
        $this->kirimUbah($bahan, ['nama_bahan' => 'Susu UHT'] + $data)
            ->assertSessionHasErrors(['nama_bahan' => 'Nama bahan sudah digunakan']);
    }

    public function test_ubah_satuan_diperbolehkan(): void
    {
        $bahan = $this->buatBahan(['nama_bahan' => 'Es Batu', 'satuan' => 'pcs']);

        $this->kirimUbah($bahan, [
            'nama_bahan' => 'Es Batu',
            'satuan' => 'gram',
            'stok' => 10000,
            'stok_minimum' => 2000,
            'harga_beli' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame('gram', $bahan->refresh()->satuan);
    }

    public function test_validasi_ubah_gagal_membuka_kembali_form_ubah(): void
    {
        $bahan = $this->buatBahan();

        $this->actingAs($this->admin)->followingRedirects()
            ->from(route('bahan-baku.index'))
            ->put(route('bahan-baku.update', $bahan->id_bahan_baku), [
                'id_bahan_baku' => $bahan->id_bahan_baku,
                'nama_bahan' => 'Biji Kopi Arabika',
                'satuan' => 'gram',
                'stok' => 1000,
                'stok_minimum' => 250,
                'harga_beli' => 0,
            ])
            ->assertSee('bukaForm: true', false)
            ->assertSee('modeUbah: true', false)
            ->assertSee(str_replace('/', '\/', route('bahan-baku.update', $bahan->id_bahan_baku)), false)
            ->assertSee(self::PESAN_HARGA);

        $this->assertSame(150, $bahan->refresh()->harga_beli);
    }

    public function test_ubah_bahan_yang_tidak_ada_menghasilkan_404(): void
    {
        $this->actingAs($this->admin)->put(route('bahan-baku.update', 999), $this->dataValid())->assertNotFound();
        $this->actingAs($this->admin)->put('/admin/bahan-baku/abc', $this->dataValid())->assertNotFound();
    }

    // ---------- Hapus bahan baku ----------

    public function test_hapus_bahan_yang_tidak_dipakai_resep_berhasil(): void
    {
        $bahan = $this->buatBahan();

        $this->actingAs($this->admin)->delete(route('bahan-baku.destroy', $bahan->id_bahan_baku))
            ->assertRedirect(route('bahan-baku.index'))
            ->assertSessionHas('success', 'Bahan baku berhasil dihapus');

        $this->assertDatabaseMissing('bahan_baku', ['id_bahan_baku' => $bahan->id_bahan_baku]);
    }

    public function test_hapus_bahan_yang_dipakai_resep_ditolak_dengan_nama_menu(): void
    {
        $bahan = $this->buatBahan();
        // Menu Hidden ikut dicek, karena resepnya tetap memakai bahan ini
        $this->pakaiDiResep($bahan, 'Vanilla Latte', 'Hidden');
        $this->pakaiDiResep($bahan, 'Americano');

        $this->actingAs($this->admin)->delete(route('bahan-baku.destroy', $bahan->id_bahan_baku))
            ->assertRedirect(route('bahan-baku.index'))
            ->assertSessionHas('warning', 'Bahan baku tidak dapat dihapus karena masih digunakan pada resep Americano, Vanilla Latte. Hapus resep terlebih dahulu.')
            ->assertSessionMissing('success');

        $this->assertDatabaseHas('bahan_baku', ['id_bahan_baku' => $bahan->id_bahan_baku]);
    }

    public function test_pesan_hapus_ditolak_tampil_sebagai_toast_peringatan(): void
    {
        $bahan = $this->buatBahan();
        $this->pakaiDiResep($bahan, 'Americano');

        $this->actingAs($this->admin)->followingRedirects()
            ->delete(route('bahan-baku.destroy', $bahan->id_bahan_baku))
            ->assertSee('data-toast="peringatan"', false)
            ->assertSee('masih digunakan pada resep Americano');
    }

    public function test_hapus_bahan_yang_tidak_ada_menghasilkan_404(): void
    {
        $this->actingAs($this->admin)->delete(route('bahan-baku.destroy', 999))->assertNotFound();
    }
}
