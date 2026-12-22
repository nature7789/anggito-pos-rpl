<?php

namespace Tests\Feature;

use App\Models\PengeluaranOperasional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pengujian Pencatatan Pengeluaran Operasional (SCP-005 c, use case 4.3.5, SRS 6.1 e.3–4, 6.2 e.3).
 */
class PengeluaranTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // 22 Des 2026 pukul 23:30 WIB (zona aplikasi Asia/Jakarta)
        $this->travelTo('2026-12-22 23:30:00');

        $this->admin = User::factory()->admin()->create();
        $this->kasir = User::factory()->kasir()->create();
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'kategori' => 'Es Batu',
            'jumlah' => 15000,
            'tanggal' => '2026-12-22',
            'keterangan' => 'Beli es batu 2 karung',
        ], $ubah);
    }

    private function simpan(array $data, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->admin)
            ->from(route('pengeluaran.create'))
            ->post(route('pengeluaran.store'), $data);
    }

    // ---------- Hak akses ----------

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('pengeluaran.create'))->assertRedirect('/login');
        $this->post(route('pengeluaran.store'), $this->dataValid())->assertRedirect('/login');
    }

    public function test_kasir_mendapat_403(): void
    {
        $this->actingAs($this->kasir)->get(route('pengeluaran.create'))->assertForbidden();
        $this->simpan($this->dataValid(), $this->kasir)->assertForbidden();
        $this->assertSame(0, PengeluaranOperasional::count());
    }

    public function test_sidebar_admin_berisi_pengeluaran_dan_kasir_tidak(): void
    {
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertSee(route('pengeluaran.create'), false)
            ->assertSee('Pengeluaran Operasional');

        $this->actingAs($this->kasir)->get(route('kasir.dashboard'))
            ->assertDontSee(route('pengeluaran.create'), false);
    }

    // ---------- Form (tampilkanFormPengeluaran) ----------

    public function test_form_menampilkan_input_dan_kategori(): void
    {
        $respons = $this->actingAs($this->admin)->get(route('pengeluaran.create'))->assertOk();

        foreach (['Es Batu', 'Listrik', 'Gas', 'Kemasan', 'Lain-lain'] as $kategori) {
            $respons->assertSee('<option value="'.$kategori.'"', false);
        }

        $respons->assertSee('name="kategori"', false)
            ->assertSee('name="jumlah"', false)
            ->assertSee('name="keterangan"', false)
            ->assertSee('name="tanggal" type="date" value="2026-12-22"', false)
            ->assertSee('max="2026-12-22"', false)
            ->assertSee(route('pengeluaran.store'), false)
            ->assertSee('Nominal');
    }

    // ---------- Simpan ----------

    public function test_pengeluaran_valid_tersimpan(): void
    {
        $this->simpan($this->dataValid())
            ->assertRedirect(route('pengeluaran.create'))
            ->assertSessionHas('success', 'Pengeluaran berhasil dicatat');

        $data = PengeluaranOperasional::first();
        $this->assertSame($this->admin->id_user, $data->id_user);
        $this->assertSame('Es Batu', $data->kategori);
        $this->assertSame(15000, $data->jumlah);
        $this->assertSame('2026-12-22', $data->tanggal->toDateString());
        $this->assertSame('Beli es batu 2 karung', $data->keterangan);
    }

    #[DataProvider('dataKategori')]
    public function test_semua_kategori_bisa_disimpan(string $kategori): void
    {
        $this->simpan($this->dataValid(['kategori' => $kategori]))->assertSessionHasNoErrors();

        $this->assertSame($kategori, PengeluaranOperasional::first()->kategori);
    }

    public static function dataKategori(): array
    {
        return array_map(fn ($k) => [$k], array_combine(PengeluaranOperasional::KATEGORI, PengeluaranOperasional::KATEGORI));
    }

    public function test_keterangan_opsional_dan_tanggal_lampau_boleh(): void
    {
        $this->simpan($this->dataValid(['keterangan' => '', 'tanggal' => '2025-01-31']))->assertSessionHasNoErrors();

        $data = PengeluaranOperasional::first();
        $this->assertNull($data->keterangan);
        $this->assertSame('2025-01-31', $data->tanggal->toDateString());
    }

    public function test_keterangan_tepat_255_karakter_boleh(): void
    {
        $this->simpan($this->dataValid(['keterangan' => str_repeat('é', 255)]))->assertSessionHasNoErrors();

        $this->assertSame(1, PengeluaranOperasional::count());
    }

    public function test_id_user_dari_form_diabaikan(): void
    {
        $this->simpan($this->dataValid(['id_user' => $this->kasir->id_user]));

        $this->assertSame($this->admin->id_user, PengeluaranOperasional::first()->id_user);
    }

    // ---------- Validasi (SRS 6.2 e.3) ----------

    public static function dataTidakValid(): array
    {
        return [
            'kategori kosong' => [['kategori' => ''], 'kategori', 'Kategori wajib dipilih'],
            'kategori di luar pilihan' => [['kategori' => 'Air Galon'], 'kategori', 'Kategori wajib dipilih'],
            'nominal kosong' => [['jumlah' => ''], 'jumlah', 'Nominal harus berupa angka positif'],
            'nominal nol' => [['jumlah' => '0'], 'jumlah', 'Nominal harus berupa angka positif'],
            'nominal negatif' => [['jumlah' => '-5000'], 'jumlah', 'Nominal harus berupa angka positif'],
            'nominal desimal' => [['jumlah' => '1500.5'], 'jumlah', 'Nominal harus berupa angka positif'],
            'nominal huruf' => [['jumlah' => 'abc'], 'jumlah', 'Nominal harus berupa angka positif'],
            'nominal melebihi batas kolom' => [['jumlah' => '4294967296'], 'jumlah', 'Nominal harus berupa angka positif'],
            'tanggal kosong' => [['tanggal' => ''], 'tanggal', 'Tanggal wajib diisi'],
            'tanggal format salah' => [['tanggal' => '22/12/2026'], 'tanggal', 'Tanggal wajib diisi'],
            'tanggal tidak ada' => [['tanggal' => '2026-02-31'], 'tanggal', 'Tanggal wajib diisi'],
            'tanggal besok' => [['tanggal' => '2026-12-23'], 'tanggal', 'Tanggal tidak boleh melebihi hari ini'],
            'keterangan 256 karakter' => [['keterangan' => str_repeat('a', 256)], 'keterangan', 'Keterangan maksimal 255 karakter'],
        ];
    }

    #[DataProvider('dataTidakValid')]
    public function test_validasi_input(array $ubah, string $field, string $pesan): void
    {
        $this->simpan($this->dataValid($ubah))
            ->assertRedirect(route('pengeluaran.create'))
            ->assertSessionHasErrors([$field => $pesan]);

        $this->assertSame(0, PengeluaranOperasional::count());
    }

    public function test_hari_ini_mengikuti_wib(): void
    {
        // Pukul 23:30 WIB tanggal 22 masih "hari ini"; tanggal 23 belum boleh
        $this->simpan($this->dataValid(['tanggal' => '2026-12-22']))->assertSessionHasNoErrors();

        // 22 Des 17:30 UTC = 23 Des 00:30 WIB: tanggal 23 sudah "hari ini" (di UTC belum)
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-22 17:30:00', 'UTC'));
        $this->simpan($this->dataValid(['tanggal' => '2026-12-23']))->assertSessionHasNoErrors();
        $this->simpan($this->dataValid(['tanggal' => '2026-12-24']))
            ->assertSessionHasErrors(['tanggal' => 'Tanggal tidak boleh melebihi hari ini']);

        $this->assertSame(2, PengeluaranOperasional::count());
    }

    public function test_pesan_error_dan_isian_lama_tampil_di_form(): void
    {
        $this->simpan([
            'kategori' => 'Gas',
            'jumlah' => '-1',
            'tanggal' => '2026-12-20',
            'keterangan' => 'Isi ulang <b>gas</b>',
        ]);

        $this->actingAs($this->admin)->get(route('pengeluaran.create'))
            ->assertSee('Nominal harus berupa angka positif')
            ->assertSee('<option value="Gas" selected', false)
            ->assertSee('value="-1"', false)
            ->assertSee('value="2026-12-20"', false)
            ->assertSee('value="Isi ulang &lt;b&gt;gas&lt;/b&gt;"', false);
    }

    // ---------- S3-04: kasus batas dan basis path (docs/PENGUJIAN.md Sprint 3) ----------

    /**
     * Pendukung basis path store() + validasiInput(): semua pesan dikumpulkan sekaligus.
     */
    public function test_semua_input_kosong_menampilkan_semua_pesan(): void
    {
        $this->simpan(['kategori' => '', 'jumlah' => '', 'tanggal' => '', 'keterangan' => ''])
            ->assertRedirect(route('pengeluaran.create'))
            ->assertSessionHasErrors([
                'kategori' => 'Kategori wajib dipilih',
                'jumlah' => 'Nominal harus berupa angka positif',
                'tanggal' => 'Tanggal wajib diisi',
            ])
            ->assertSessionDoesntHaveErrors('keterangan');

        $this->assertSame(0, PengeluaranOperasional::count());
    }

    public function test_nominal_batas_bawah_dan_atas_diterima(): void
    {
        $this->simpan($this->dataValid(['jumlah' => '1']))->assertSessionHasNoErrors();
        $this->simpan($this->dataValid(['jumlah' => '4294967295']))->assertSessionHasNoErrors();

        $this->assertSame([1, 4294967295], PengeluaranOperasional::orderBy('id_pengeluaran')->pluck('jumlah')->all());
    }
}
