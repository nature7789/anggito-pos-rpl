<?php

namespace Tests\Feature;

use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pengujian fitur Mengelola Data Menu (SCP-003).
 */
class MenuTest extends TestCase
{
    use RefreshDatabase;

    private const PESAN_RIWAYAT = "Menu tidak dapat dihapus karena masih ada di riwayat transaksi. Status menu diubah menjadi 'Hidden'.";

    private User $admin;

    private User $kasir;

    private KategoriMenu $kopi;

    private KategoriMenu $nonKopi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        // File uji disimpan di disk palsu, bukan di storage asli
        Storage::fake('public');

        $this->admin = User::factory()->admin()->create(['nama' => 'Administrator']);
        $this->kasir = User::factory()->kasir()->create();
        $this->kopi = KategoriMenu::create(['nama_kategori' => 'Kopi']);
        $this->nonKopi = KategoriMenu::create(['nama_kategori' => 'Non-Kopi']);
    }

    private function buatMenu(array $data = []): Menu
    {
        return Menu::create(array_merge([
            'id_kategori' => $this->kopi->id_kategori,
            'nama_menu' => 'Americano',
            'harga' => 15000,
            'gambar' => null,
            'status' => 'Aktif',
        ], $data));
    }

    private function dataValid(array $ganti = []): array
    {
        return array_merge([
            'nama_menu' => 'Aren Latte',
            'id_kategori' => $this->kopi->id_kategori,
            'harga' => 19000,
            'gambar' => UploadedFile::fake()->image('aren-latte.jpg', 400, 400)->size(300),
            'status' => 'Aktif',
        ], $ganti);
    }

    private function kirimTambah(array $data): TestResponse
    {
        return $this->actingAs($this->admin)->from(route('menu.create'))->post(route('menu.store'), $data);
    }

    private function kirimUbah(Menu $menu, array $data): TestResponse
    {
        return $this->actingAs($this->admin)
            ->from(route('menu.edit', $menu->id_menu))
            ->put(route('menu.update', $menu->id_menu), $data);
    }

    /**
     * Mencatat menu ke riwayat transaksi. Model Transaksi baru dibuat di Sprint 2,
     * jadi data uji dimasukkan langsung ke tabel.
     */
    private function catatDiTransaksi(Menu $menu): void
    {
        $idTransaksi = DB::table('transaksi')->insertGetId([
            'id_user' => $this->kasir->id_user,
            'tanggal' => now(),
            'total' => $menu->harga,
            'metode_pembayaran' => 'Tunai',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('detail_transaksi')->insert([
            'id_transaksi' => $idTransaksi,
            'id_menu' => $menu->id_menu,
            'jumlah' => 1,
            'harga' => $menu->harga,
            'subtotal' => $menu->harga,
            'catatan' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // ---------- Hak akses ----------

    public function test_tamu_diarahkan_ke_login(): void
    {
        $menu = $this->buatMenu();

        $this->get(route('menu.index'))->assertRedirect('/login');
        $this->get(route('menu.create'))->assertRedirect('/login');
        $this->post(route('menu.store'))->assertRedirect('/login');
        $this->get(route('menu.edit', $menu->id_menu))->assertRedirect('/login');
        $this->put(route('menu.update', $menu->id_menu))->assertRedirect('/login');
        $this->delete(route('menu.destroy', $menu->id_menu))->assertRedirect('/login');
    }

    public function test_kasir_mendapat_403_di_semua_halaman_menu(): void
    {
        $menu = $this->buatMenu();
        $this->actingAs($this->kasir);

        $this->get(route('menu.index'))->assertForbidden();
        $this->get(route('menu.create'))->assertForbidden();
        $this->post(route('menu.store'), $this->dataValid())->assertForbidden();
        $this->get(route('menu.edit', $menu->id_menu))->assertForbidden();
        $this->put(route('menu.update', $menu->id_menu), $this->dataValid())->assertForbidden();
        $this->delete(route('menu.destroy', $menu->id_menu))->assertForbidden();

        $this->assertDatabaseCount('menu', 1);
        $this->assertDatabaseHas('menu', ['id_menu' => $menu->id_menu, 'status' => 'Aktif']);
    }

    // ---------- Daftar menu ----------

    public function test_daftar_menu_menampilkan_data_menu(): void
    {
        $this->buatMenu(['nama_menu' => 'Americano', 'harga' => 15000]);
        $this->buatMenu(['nama_menu' => 'Red Velvet', 'harga' => 18000, 'id_kategori' => $this->nonKopi->id_kategori, 'status' => 'Hidden']);

        $this->actingAs($this->admin)->get(route('menu.index'))
            ->assertOk()
            ->assertSee('Kelola Data Menu')
            ->assertSee('Tambah Menu')
            ->assertSee('Americano')
            ->assertSee('Red Velvet')
            ->assertSee('Non-Kopi')
            ->assertSee('Rp 15.000')
            ->assertSee('Rp 18.000')
            ->assertSee('bg-sage', false)
            ->assertSee('bg-hidden/20', false)
            ->assertSee('Yakin ingin menghapus menu ini?');
    }

    public function test_daftar_menu_memakai_placeholder_jika_tanpa_gambar_dan_thumbnail_jika_ada(): void
    {
        $this->buatMenu(['nama_menu' => 'Americano', 'gambar' => null]);
        $this->buatMenu(['nama_menu' => 'Aren Latte', 'gambar' => 'menu/aren.jpg']);

        $this->actingAs($this->admin)->get(route('menu.index'))
            ->assertSee('data-lucide="image"', false)
            ->assertSee(Storage::url('menu/aren.jpg'), false);
    }

    public function test_nama_menu_berisi_kode_html_tampil_sebagai_teks(): void
    {
        $this->buatMenu(['nama_menu' => '<script>alert(1)</script>']);

        // Blade {{ }} mengubah < > menjadi &lt; &gt;, jadi skrip tidak dijalankan browser
        $this->actingAs($this->admin)->get(route('menu.index'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_daftar_menu_kosong_menampilkan_belum_ada_menu(): void
    {
        $this->actingAs($this->admin)->get(route('menu.index'))
            ->assertOk()
            ->assertSee('Belum ada menu');
    }

    public function test_dashboard_admin_menampilkan_tautan_kelola_data_menu(): void
    {
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertSee('href="'.route('menu.index').'"', false);
    }

    // ---------- Tambah menu ----------

    public function test_form_tambah_menampilkan_input_dan_pilihan_kategori(): void
    {
        $respon = $this->actingAs($this->admin)->get(route('menu.create'))
            ->assertOk()
            ->assertSee('Tambah Menu')
            ->assertSee('name="nama_menu"', false)
            ->assertSee('name="id_kategori"', false)
            ->assertSee('name="harga"', false)
            ->assertSee('name="gambar"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('Kopi')
            ->assertSee('Non-Kopi')
            ->assertSee('JPG/PNG, maks 2 MB');

        // Status Aktif terpilih saat form tambah dibuka; Hidden tidak
        $this->assertMatchesRegularExpression('/value="Aktif"[^>]*checked/', $respon->getContent());
        $this->assertDoesNotMatchRegularExpression('/value="Hidden"[^>]*checked/', $respon->getContent());
    }

    public function test_tambah_menu_berhasil_menyimpan_data_dan_gambar(): void
    {
        $this->kirimTambah($this->dataValid())
            ->assertRedirect(route('menu.index'))
            ->assertSessionHas('success', 'Menu berhasil ditambahkan');

        $menu = Menu::where('nama_menu', 'Aren Latte')->first();
        $this->assertNotNull($menu);
        $this->assertSame(19000, $menu->harga);
        $this->assertSame('Aktif', $menu->status);
        $this->assertStringStartsWith('menu/', $menu->gambar);
        Storage::disk('public')->assertExists($menu->gambar);
    }

    public function test_tambah_menu_png_dan_status_hidden_berhasil(): void
    {
        $this->kirimTambah($this->dataValid([
            'gambar' => UploadedFile::fake()->image('matcha.png'),
            'status' => 'Hidden',
        ]))->assertSessionHas('success', 'Menu berhasil ditambahkan');

        $this->assertDatabaseHas('menu', ['nama_menu' => 'Aren Latte', 'status' => 'Hidden']);
    }

    /**
     * Setiap aturan validasi SRS 6.2 c dan pesannya (PRD 6.2).
     */
    public static function dataTidakValid(): array
    {
        return [
            'nama kosong' => ['nama_menu', '', 'Nama menu wajib diisi'],
            'nama lebih dari 50 karakter' => ['nama_menu', str_repeat('a', 51), 'Nama menu maksimal 50 karakter'],
            'kategori kosong' => ['id_kategori', '', 'Kategori wajib dipilih'],
            'kategori tidak ada' => ['id_kategori', 999, 'Kategori wajib dipilih'],
            'harga kosong' => ['harga', '', 'Harga harus berupa angka positif'],
            'harga nol' => ['harga', 0, 'Harga harus berupa angka positif'],
            'harga negatif' => ['harga', -5000, 'Harga harus berupa angka positif'],
            'harga huruf' => ['harga', 'lima ribu', 'Harga harus berupa angka positif'],
            'harga desimal' => ['harga', '15000.5', 'Harga harus berupa angka positif'],
            'harga melebihi batas kolom' => ['harga', '4294967296', 'Harga harus berupa angka positif'],
            'status kosong' => ['status', '', 'Status wajib dipilih'],
            'status di luar pilihan' => ['status', 'Habis', 'Status wajib dipilih'],
        ];
    }

    #[DataProvider('dataTidakValid')]
    public function test_tambah_menu_dengan_input_tidak_valid_ditolak(string $field, mixed $nilai, string $pesan): void
    {
        $this->kirimTambah($this->dataValid([$field => $nilai]))
            ->assertRedirect(route('menu.create'))
            ->assertSessionHasErrors([$field => $pesan]);

        $this->assertDatabaseCount('menu', 0);
    }

    public function test_nama_menu_yang_sudah_ada_ditolak(): void
    {
        $this->buatMenu(['nama_menu' => 'Aren Latte']);

        $this->kirimTambah($this->dataValid(['nama_menu' => 'Aren Latte']))
            ->assertSessionHasErrors(['nama_menu' => 'Nama menu sudah digunakan']);

        $this->assertDatabaseCount('menu', 1);
    }

    public function test_gambar_wajib_saat_tambah(): void
    {
        $data = $this->dataValid();
        unset($data['gambar']);

        $this->kirimTambah($data)->assertSessionHasErrors(['gambar' => 'Gambar wajib diunggah']);
        $this->assertDatabaseCount('menu', 0);
    }

    public static function gambarTidakValid(): array
    {
        return [
            'PDF' => [fn () => UploadedFile::fake()->create('menu.pdf', 100, 'application/pdf')],
            'GIF' => [fn () => UploadedFile::fake()->image('menu.gif')],
            'lebih dari 2 MB' => [fn () => UploadedFile::fake()->image('besar.jpg')->size(2049)],
        ];
    }

    #[DataProvider('gambarTidakValid')]
    public function test_gambar_format_atau_ukuran_salah_ditolak(callable $buatGambar): void
    {
        $this->kirimTambah($this->dataValid(['gambar' => $buatGambar()]))
            ->assertSessionHasErrors(['gambar' => 'Format gambar harus JPG/PNG maksimal 2 MB']);

        $this->assertDatabaseCount('menu', 0);
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_gambar_tepat_2_mb_diterima(): void
    {
        $this->kirimTambah($this->dataValid(['gambar' => UploadedFile::fake()->image('pas.jpg')->size(2048)]))
            ->assertSessionHas('success', 'Menu berhasil ditambahkan');
    }

    public function test_input_lama_tetap_terisi_setelah_validasi_gagal(): void
    {
        $this->kirimTambah($this->dataValid(['harga' => 0]))
            ->assertSessionHasInput('nama_menu', 'Aren Latte')
            ->assertSessionHasInput('status', 'Aktif');
    }

    // ---------- Ubah menu ----------

    public function test_form_ubah_terisi_data_lama(): void
    {
        $menu = $this->buatMenu(['nama_menu' => 'Americano', 'harga' => 15000]);

        $this->actingAs($this->admin)->get(route('menu.edit', $menu->id_menu))
            ->assertOk()
            ->assertSee('Ubah Menu')
            ->assertSee('value="Americano"', false)
            ->assertSee('value="15000"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('<option value="'.$this->kopi->id_kategori.'" selected>Kopi</option>', false);
    }

    public function test_ubah_menu_tanpa_gambar_baru_mempertahankan_gambar_lama(): void
    {
        Storage::disk('public')->put('menu/lama.jpg', 'isi');
        $menu = $this->buatMenu(['gambar' => 'menu/lama.jpg']);

        $this->kirimUbah($menu, [
            'nama_menu' => 'Americano Panas',
            'id_kategori' => $this->kopi->id_kategori,
            'harga' => 16000,
            'status' => 'Aktif',
        ])->assertRedirect(route('menu.index'))
            ->assertSessionHas('success', 'Menu berhasil diupdate');

        $menu->refresh();
        $this->assertSame('Americano Panas', $menu->nama_menu);
        $this->assertSame(16000, $menu->harga);
        $this->assertSame('menu/lama.jpg', $menu->gambar);
        Storage::disk('public')->assertExists('menu/lama.jpg');
    }

    public function test_ubah_menu_dengan_gambar_baru_menghapus_file_lama(): void
    {
        Storage::disk('public')->put('menu/lama.jpg', 'isi');
        $menu = $this->buatMenu(['gambar' => 'menu/lama.jpg']);

        $this->kirimUbah($menu, $this->dataValid(['nama_menu' => 'Americano']))
            ->assertSessionHas('success', 'Menu berhasil diupdate');

        $menu->refresh();
        $this->assertNotSame('menu/lama.jpg', $menu->gambar);
        Storage::disk('public')->assertExists($menu->gambar);
        Storage::disk('public')->assertMissing('menu/lama.jpg');
    }

    public function test_ubah_menu_boleh_memakai_nama_sendiri_tetapi_tidak_nama_menu_lain(): void
    {
        $americano = $this->buatMenu(['nama_menu' => 'Americano']);
        $this->buatMenu(['nama_menu' => 'Aren Latte']);

        $data = ['id_kategori' => $this->kopi->id_kategori, 'harga' => 15000, 'status' => 'Aktif'];

        $this->kirimUbah($americano, $data + ['nama_menu' => 'Americano'])
            ->assertSessionHas('success', 'Menu berhasil diupdate');

        $this->kirimUbah($americano, $data + ['nama_menu' => 'Aren Latte'])
            ->assertSessionHasErrors(['nama_menu' => 'Nama menu sudah digunakan']);

        $this->assertSame('Americano', $americano->refresh()->nama_menu);
    }

    public function test_ubah_status_menu_menjadi_hidden(): void
    {
        $menu = $this->buatMenu();

        $this->kirimUbah($menu, [
            'nama_menu' => 'Americano',
            'id_kategori' => $this->kopi->id_kategori,
            'harga' => 15000,
            'status' => 'Hidden',
        ])->assertSessionHas('success', 'Menu berhasil diupdate');

        $this->assertSame('Hidden', $menu->refresh()->status);
    }

    public function test_ubah_menu_dengan_harga_tidak_valid_ditolak(): void
    {
        $menu = $this->buatMenu(['harga' => 15000]);

        $this->kirimUbah($menu, [
            'nama_menu' => 'Americano',
            'id_kategori' => $this->kopi->id_kategori,
            'harga' => -1,
            'status' => 'Aktif',
        ])->assertRedirect(route('menu.edit', $menu->id_menu))
            ->assertSessionHasErrors(['harga' => 'Harga harus berupa angka positif']);

        $this->assertSame(15000, $menu->refresh()->harga);
    }

    public function test_ubah_menu_yang_tidak_ada_menghasilkan_404(): void
    {
        $this->actingAs($this->admin)->get(route('menu.edit', 999))->assertNotFound();
        $this->actingAs($this->admin)->put(route('menu.update', 999), $this->dataValid())->assertNotFound();
    }

    // ---------- Hapus menu ----------

    public function test_tombol_hapus_terhubung_ke_modal_dan_form_delete(): void
    {
        $menu = $this->buatMenu(['nama_menu' => 'Caramel Latte']);

        $html = $this->actingAs($this->admin)->get(route('menu.index'))->assertOk()->getContent();

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        // Tombol hapus milik menu ini: action ke menu.destroy dan mengirim event modal
        $tombol = $xpath->query('//button[@aria-label="Hapus Caramel Latte"]')->item(0);
        $this->assertNotNull($tombol);
        $this->assertSame(route('menu.destroy', $menu->id_menu), $tombol->getAttribute('data-action'));
        $this->assertStringContainsString("\$dispatch('buka-modal-hapus'", $dom->saveHTML($tombol));

        // Alpine hanya memasang x-on:click di dalam elemen ber-x-data
        $this->assertGreaterThan(0, $xpath->query('ancestor::*[@x-data]', $tombol)->length,
            'Tombol Hapus harus berada di dalam elemen ber-x-data agar klik-nya dipasang Alpine.');

        // Modal mendengar event yang sama, form-nya DELETE dengan CSRF
        $modal = $xpath->query('//div[@role="dialog"]')->item(0);
        $this->assertNotNull($modal);
        $this->assertStringContainsString('x-on:buka-modal-hapus.window', $dom->saveHTML($modal));
        $form = $xpath->query('.//form[@method="POST"]', $modal)->item(0);
        $this->assertNotNull($form);
        $this->assertSame(1, $xpath->query('.//input[@name="_token"]', $form)->length);
        $this->assertSame('DELETE', $xpath->query('.//input[@name="_method"]', $form)->item(0)?->getAttribute('value'));
    }

    public function test_hapus_menu_tanpa_riwayat_menghapus_data_dan_gambar(): void
    {
        Storage::disk('public')->put('menu/americano.jpg', 'isi');
        $menu = $this->buatMenu(['gambar' => 'menu/americano.jpg']);

        $this->actingAs($this->admin)->delete(route('menu.destroy', $menu->id_menu))
            ->assertRedirect(route('menu.index'))
            ->assertSessionHas('success', 'Menu berhasil dihapus');

        $this->assertDatabaseMissing('menu', ['id_menu' => $menu->id_menu]);
        Storage::disk('public')->assertMissing('menu/americano.jpg');
    }

    public function test_hapus_menu_tanpa_gambar_berhasil(): void
    {
        $menu = $this->buatMenu(['gambar' => null]);

        $this->actingAs($this->admin)->delete(route('menu.destroy', $menu->id_menu))
            ->assertSessionHas('success', 'Menu berhasil dihapus');

        $this->assertDatabaseMissing('menu', ['id_menu' => $menu->id_menu]);
    }

    public function test_hapus_menu_yang_punya_riwayat_transaksi_mengubah_status_menjadi_hidden(): void
    {
        Storage::disk('public')->put('menu/americano.jpg', 'isi');
        $menu = $this->buatMenu(['gambar' => 'menu/americano.jpg', 'status' => 'Aktif']);
        $this->catatDiTransaksi($menu);

        $this->actingAs($this->admin)->delete(route('menu.destroy', $menu->id_menu))
            ->assertRedirect(route('menu.index'))
            ->assertSessionHas('warning', self::PESAN_RIWAYAT)
            ->assertSessionMissing('success');

        // Menu tetap ada (riwayat transaksi utuh), status Hidden, gambar tidak dihapus
        $this->assertDatabaseHas('menu', ['id_menu' => $menu->id_menu, 'status' => 'Hidden']);
        $this->assertDatabaseCount('detail_transaksi', 1);
        Storage::disk('public')->assertExists('menu/americano.jpg');
    }

    public function test_pesan_hidden_tampil_sebagai_toast_peringatan(): void
    {
        $menu = $this->buatMenu();
        $this->catatDiTransaksi($menu);

        $this->actingAs($this->admin)
            ->followingRedirects()
            ->delete(route('menu.destroy', $menu->id_menu))
            ->assertSee('data-toast="peringatan"', false)
            ->assertSee('Menu tidak dapat dihapus karena masih ada di riwayat transaksi.');
    }

    public function test_hapus_menu_yang_tidak_ada_menghasilkan_404(): void
    {
        $this->actingAs($this->admin)->delete(route('menu.destroy', 999))->assertNotFound();
    }
}
