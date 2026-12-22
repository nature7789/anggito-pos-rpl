<?php

namespace Tests\Feature;

use App\Http\Controllers\TutupKasirController;
use App\Models\Transaksi;
use App\Models\TutupKasir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pengujian fitur Tutup Kasir (SCP-005 a–b, use case 4.3.5, SRS 6.1 e.1–2, 6.2 e.1–2).
 */
class TutupKasirTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-12-22 21:00:00');

        $this->admin = User::factory()->admin()->create(['nama' => 'Administrator']);
        $this->kasir = User::factory()->kasir()->create();

        // Hari ini: Tunai 15.000 + 35.000 = 50.000 (QRIS dan hari lain tidak dihitung)
        $this->transaksi('2026-12-22 09:00:00', 15000, 'Tunai');
        $this->transaksi('2026-12-22 12:00:00', 35000, 'Tunai');
        $this->transaksi('2026-12-22 13:00:00', 22000, 'QRIS');
        $this->transaksi('2026-12-21 20:00:00', 99000, 'Tunai');
    }

    private function transaksi(string $tanggal, int $total, string $metode): void
    {
        Transaksi::create([
            'id_user' => $this->kasir->id_user,
            'tanggal' => $tanggal,
            'total' => $total,
            'metode_pembayaran' => $metode,
        ]);
    }

    private function simpan(array $data, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->admin)
            ->from(route('tutup-kasir.index'))
            ->post(route('tutup-kasir.simpan'), $data);
    }

    // ---------- Hak akses (SRS 5.1.3 b, d) ----------

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('tutup-kasir.index'))->assertRedirect('/login');
        $this->post(route('tutup-kasir.simpan'), ['uang_fisik' => 50000])->assertRedirect('/login');
    }

    public function test_kasir_mendapat_403(): void
    {
        $this->actingAs($this->kasir)->get(route('tutup-kasir.index'))->assertForbidden();
        $this->simpan(['uang_fisik' => 50000], $this->kasir)->assertForbidden();
        $this->assertSame(0, TutupKasir::count());
    }

    public function test_sidebar_admin_berisi_tutup_kasir_dan_kasir_tidak(): void
    {
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertSee(route('tutup-kasir.index'), false)
            ->assertSee('Tutup Kasir');

        $this->actingAs($this->kasir)->get(route('kasir.dashboard'))
            ->assertDontSee(route('tutup-kasir.index'), false);
    }

    // ---------- Menampilkan total tunai ideal (SCP-005 a) ----------

    public function test_halaman_menampilkan_total_tunai_hari_ini(): void
    {
        $this->actingAs($this->admin)->get(route('tutup-kasir.index'))
            ->assertOk()
            ->assertSee('Total Tunai Seharusnya')
            ->assertSee('Rp 50.000')
            ->assertSee('name="uang_fisik"', false)
            ->assertSee('name="keterangan"', false)
            ->assertSee(route('tutup-kasir.simpan'), false);
    }

    // ---------- Simpan dan hitung selisih (SCP-005 b, SRS 6.1 e.1) ----------

    public function test_uang_pas_tersimpan_dengan_selisih_nol(): void
    {
        Log::spy();

        $this->simpan(['uang_fisik' => 50000])
            ->assertRedirect(route('tutup-kasir.index'))
            ->assertSessionHas('success', 'Tutup kasir berhasil disimpan');

        $tutup = TutupKasir::first();
        $this->assertSame('2026-12-22', $tutup->tanggal->toDateString());
        $this->assertSame($this->admin->id_user, $tutup->id_user);
        $this->assertSame(50000, $tutup->total_kas);
        $this->assertSame(50000, $tutup->uang_fisik);
        $this->assertSame(0, $tutup->selisih);
        $this->assertNull($tutup->keterangan);
        Log::shouldNotHaveReceived('warning');
    }

    public function test_selisih_kecil_tanpa_keterangan_boleh_disimpan(): void
    {
        $this->simpan(['uang_fisik' => 46000])->assertSessionHasNoErrors();

        $this->assertSame(-4000, TutupKasir::first()->selisih);
    }

    public function test_selisih_kecil_dengan_keterangan_tersimpan(): void
    {
        $this->simpan(['uang_fisik' => 52000, 'keterangan' => 'Kembalian kurang diberikan'])->assertSessionHasNoErrors();

        $tutup = TutupKasir::first();
        $this->assertSame(2000, $tutup->selisih);
        $this->assertSame('Kembalian kurang diberikan', $tutup->keterangan);
    }

    public function test_tepat_sepuluh_persen_tidak_wajib_keterangan(): void
    {
        Log::spy();

        $this->simpan(['uang_fisik' => 45000])->assertSessionHasNoErrors();

        $this->assertSame(-5000, TutupKasir::first()->selisih);
        Log::shouldNotHaveReceived('warning');
    }

    public function test_total_kas_dan_selisih_dari_form_diabaikan(): void
    {
        $this->simpan(['uang_fisik' => 50000, 'total_kas' => 1, 'selisih' => 999, 'tanggal' => '2026-01-01']);

        $tutup = TutupKasir::first();
        $this->assertSame(50000, $tutup->total_kas);
        $this->assertSame(0, $tutup->selisih);
        $this->assertSame('2026-12-22', $tutup->tanggal->toDateString());
    }

    // ---------- Selisih > 10% (alur alternatif 4.3.5, SRS 6.2 e.2, 5.1.3 f) ----------

    public function test_selisih_besar_tanpa_keterangan_ditolak_dan_tidak_dicatat(): void
    {
        Log::spy();

        $this->simpan(['uang_fisik' => 40000, 'keterangan' => '   '])
            ->assertRedirect(route('tutup-kasir.index'))
            ->assertSessionHasErrors(['keterangan' => 'Keterangan wajib diisi karena selisih lebih dari 10%']);

        $this->assertSame(0, TutupKasir::count());
        Log::shouldNotHaveReceived('warning');
    }

    public function test_selisih_besar_dengan_keterangan_tersimpan_dan_dicatat_anomali(): void
    {
        Log::spy();

        $this->simpan(['uang_fisik' => 60000, 'keterangan' => 'Uang titipan pemilik'])
            ->assertSessionHas('success', 'Tutup kasir berhasil disimpan');

        $tutup = TutupKasir::first();
        $this->assertSame(10000, $tutup->selisih);
        $this->assertTrue($tutup->isAnomali());

        Log::shouldHaveReceived('warning')->once()->withArgs(function (string $pesan, array $data) {
            return $pesan === 'Anomali tutup kasir: selisih lebih dari 10%'
                && $data['tanggal'] === '2026-12-22'
                && $data['total_kas'] === 50000
                && $data['uang_fisik'] === 60000
                && $data['selisih'] === 10000
                && $data['keterangan'] === 'Uang titipan pemilik';
        });
    }

    public function test_total_kas_nol_dan_uang_nol_tidak_anomali(): void
    {
        Transaksi::query()->delete();

        $this->simpan(['uang_fisik' => 0])->assertSessionHasNoErrors();

        $this->assertSame(0, TutupKasir::first()->selisih);
    }

    public function test_total_kas_nol_dan_ada_uang_wajib_keterangan(): void
    {
        Transaksi::query()->delete();

        $this->simpan(['uang_fisik' => 5000])
            ->assertSessionHasErrors(['keterangan' => 'Keterangan wajib diisi karena selisih lebih dari 10%']);
        $this->assertSame(0, TutupKasir::count());

        $this->simpan(['uang_fisik' => 5000, 'keterangan' => 'Uang modal tertinggal'])->assertSessionHasNoErrors();
        $this->assertSame(5000, TutupKasir::first()->selisih);
    }

    // ---------- Validasi uang fisik (SRS 6.2 e.1) ----------

    public static function dataUangFisikSalah(): array
    {
        return [
            'kosong' => ['', 'Uang fisik wajib diisi'],
            'tidak dikirim' => [null, 'Uang fisik wajib diisi'],
            'huruf' => ['abc', 'Uang fisik harus berupa angka'],
            'negatif' => ['-1000', 'Uang fisik harus berupa angka'],
            'desimal' => ['50000.5', 'Uang fisik harus berupa angka'],
            'melebihi batas kolom' => ['4294967296', 'Uang fisik harus berupa angka'],
        ];
    }

    #[DataProvider('dataUangFisikSalah')]
    public function test_validasi_uang_fisik(?string $nilai, string $pesan): void
    {
        $data = $nilai === null ? [] : ['uang_fisik' => $nilai];

        $this->simpan($data)->assertSessionHasErrors(['uang_fisik' => $pesan]);

        $this->assertSame(0, TutupKasir::count());
    }

    public function test_pesan_error_tampil_di_halaman(): void
    {
        $this->simpan(['uang_fisik' => 'abc']);

        $this->actingAs($this->admin)->get(route('tutup-kasir.index'))
            ->assertSee('Uang fisik harus berupa angka')
            ->assertSee('value="abc"', false);
    }

    // ---------- Satu tutup kasir per tanggal (keputusan C1) ----------

    public function test_tutup_kasir_kedua_di_hari_yang_sama_ditolak(): void
    {
        $this->simpan(['uang_fisik' => 50000]);

        $this->simpan(['uang_fisik' => 10000, 'keterangan' => 'Coba lagi'])
            ->assertRedirect(route('tutup-kasir.index'))
            ->assertSessionHas('warning', 'Tutup kasir hari ini sudah dilakukan');

        $this->assertSame(1, TutupKasir::count());
        $this->assertSame(50000, TutupKasir::first()->uang_fisik);
    }

    public function test_hari_berikutnya_boleh_tutup_kasir_lagi(): void
    {
        $this->simpan(['uang_fisik' => 50000]);

        $this->travelTo('2026-12-23 21:00:00');
        $this->transaksi('2026-12-23 10:00:00', 20000, 'Tunai');
        $this->simpan(['uang_fisik' => 20000])->assertSessionHas('success');

        $this->assertSame(2, TutupKasir::count());
        $this->assertSame(20000, TutupKasir::getByTanggal('2026-12-23')->total_kas);
    }

    public function test_setelah_ditutup_halaman_menampilkan_data_tanpa_form(): void
    {
        $this->simpan(['uang_fisik' => 47000]);

        // Transaksi setelah tutup kasir tidak mengubah data yang sudah tersimpan
        $this->transaksi('2026-12-22 21:30:00', 15000, 'Tunai');

        $this->actingAs($this->admin)->get(route('tutup-kasir.index'))
            ->assertOk()
            ->assertSee('Tutup kasir hari ini sudah dilakukan')
            ->assertSee('Administrator')
            ->assertSee('Rp 50.000')
            ->assertSee('Rp 47.000')
            ->assertSee('Kurang Rp 3.000')
            ->assertDontSee('Anomali')
            ->assertDontSee('name="uang_fisik"', false);
    }

    public function test_data_anomali_ditandai_dan_keterangan_ter_escape(): void
    {
        $this->simpan(['uang_fisik' => 70000, 'keterangan' => '<b>Uang titipan</b>']);

        $this->actingAs($this->admin)->get(route('tutup-kasir.index'))
            ->assertSee('Lebih Rp 20.000')
            ->assertSee('Anomali')
            ->assertSee('&lt;b&gt;Uang titipan&lt;/b&gt;', false)
            ->assertDontSee('<b>Uang titipan</b>', false);
    }

    // ---------- S3-04: kasus batas dan basis path (docs/PENGUJIAN.md Sprint 3) ----------

    /**
     * Batas 10% dari total kas 50.000 (tepat 10% kurang = 45.000 sudah diuji di atas).
     */
    public static function dataBatasSepuluhPersen(): array
    {
        return [
            'lebih tepat 10%' => [55000, false],
            'kurang 10% lebih 1 rupiah' => [44999, true],
            'lebih 10% lebih 1 rupiah' => [55001, true],
        ];
    }

    #[DataProvider('dataBatasSepuluhPersen')]
    public function test_batas_sepuluh_persen_saat_simpan(int $uangFisik, bool $wajibKeterangan): void
    {
        $respons = $this->simpan(['uang_fisik' => $uangFisik]);

        if ($wajibKeterangan) {
            $respons->assertSessionHasErrors(['keterangan' => 'Keterangan wajib diisi karena selisih lebih dari 10%']);
            $this->assertSame(0, TutupKasir::count());

            $this->simpan(['uang_fisik' => $uangFisik, 'keterangan' => 'Selisih sudah dicek ulang'])
                ->assertSessionHasNoErrors();
        } else {
            $respons->assertSessionHasNoErrors();
        }

        $tutup = TutupKasir::first();
        $this->assertSame($uangFisik - 50000, $tutup->selisih);
        // Rumus controller (cekSelisihBesar) dan model (isAnomali) harus memberi hasil sama
        $this->assertSame($wajibKeterangan, $tutup->isAnomali());
    }

    /**
     * Basis path simpan() jalur 6: selisih ≤ 10% tetapi keterangan terlalu panjang.
     */
    public function test_keterangan_lebih_dari_16000_karakter_ditolak(): void
    {
        $this->simpan(['uang_fisik' => 50000, 'keterangan' => str_repeat('é', 16001)])
            ->assertSessionHasErrors(['keterangan' => 'Keterangan maksimal 16.000 karakter']);
        $this->assertSame(0, TutupKasir::count());

        $this->simpan(['uang_fisik' => 50000, 'keterangan' => str_repeat('é', 16000)])
            ->assertSessionHasNoErrors();
        $this->assertSame(16000, mb_strlen(TutupKasir::first()->keterangan));
    }

    /**
     * Basis path hitungSelisih() jalur 2: total kas belum dihitung, jadi dihitung dulu.
     */
    public function test_hitung_selisih_menghitung_total_tunai_jika_belum_dihitung(): void
    {
        $this->assertSame(-4000, (new TutupKasirController)->hitungSelisih(46000));
        $this->assertSame(2000, (new TutupKasirController)->hitungSelisih(52000));
        $this->assertSame(0, (new TutupKasirController)->hitungSelisih(50000));
    }

    /**
     * Basis path cekSelisihBesar() jalur 3 (method privat, dipanggil lewat ReflectionMethod).
     */
    public function test_cek_selisih_besar_menghitung_total_tunai_jika_belum_dihitung(): void
    {
        $cek = new \ReflectionMethod(TutupKasirController::class, 'cekSelisihBesar');

        $this->assertFalse($cek->invoke(new TutupKasirController, 5000));
        $this->assertTrue($cek->invoke(new TutupKasirController, 5001));
        $this->assertTrue($cek->invoke(new TutupKasirController, -5001));
    }

    // ---------- S3-06: batas uang fisik = batas kolom selisih (Temuan T1) ----------

    public function test_uang_fisik_tepat_batas_maksimal_diterima(): void
    {
        $this->simpan(['uang_fisik' => '2147483647', 'keterangan' => 'Uji batas maksimal'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Tutup kasir berhasil disimpan');

        $tutup = TutupKasir::first();
        $this->assertSame(2147483647, $tutup->uang_fisik);
        $this->assertSame(2147433647, $tutup->selisih);
        // Selisih muat di kolom INT bertanda
        $this->assertLessThanOrEqual(2147483647, $tutup->selisih);
    }

    public function test_uang_fisik_di_atas_batas_maksimal_ditolak(): void
    {
        foreach (['2147483648', '3000000000'] as $nilai) {
            $this->simpan(['uang_fisik' => $nilai, 'keterangan' => 'Uji di atas batas'])
                ->assertSessionHasErrors(['uang_fisik' => 'Uang fisik harus berupa angka']);
        }

        $this->assertSame(0, TutupKasir::count());
    }
}
