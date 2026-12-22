<?php

namespace Tests\Feature;

use App\Http\Controllers\LaporanController;
use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\PengeluaranOperasional;
use App\Models\Resep;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pengujian Dashboard dan Laporan Laba Rugi (SCP-005 d–e, use case 4.3.5, sequence 4.6.5,
 * SRS 6.1 e.5, 6.2 e.4). Laba Bersih = Omzet − HPP − Biaya Operasional.
 */
class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // Selasa, 22 Des 2026 pukul 21:00 WIB. Minggu ini: Senin 21 s.d. Minggu 27 Des
        $this->travelTo('2026-12-22 21:00:00');
        // Data asli: akun, kategori, menu, bahan baku, resep (PRD 3.11)
        $this->seed();

        $this->admin = User::where('username', 'admin')->firstOrFail();
        $this->kasir = User::where('username', 'kasir1')->firstOrFail();
    }

    /**
     * Membuat satu transaksi berisi beberapa baris [nama_menu => jumlah].
     */
    private function jual(string $tanggal, array $item, string $metode = 'Tunai'): void
    {
        $transaksi = Transaksi::create([
            'id_user' => $this->kasir->id_user,
            'tanggal' => $tanggal,
            'total' => 0,
            'metode_pembayaran' => $metode,
        ]);

        $total = 0;
        foreach ($item as $namaMenu => $jumlah) {
            $menu = Menu::where('nama_menu', $namaMenu)->firstOrFail();
            $detail = new DetailTransaksi([
                'id_transaksi' => $transaksi->id_transaksi,
                'id_menu' => $menu->id_menu,
                'jumlah' => $jumlah,
                'harga' => $menu->harga,
            ]);
            $detail->simpan();
            $total += $detail->subtotal;
        }

        $transaksi->update(['total' => $total]);
    }

    private function pengeluaran(string $tanggal, int $jumlah, string $kategori = 'Es Batu', ?string $keterangan = null): void
    {
        PengeluaranOperasional::create([
            'id_user' => $this->admin->id_user,
            'kategori' => $kategori,
            'tanggal' => $tanggal,
            'jumlah' => $jumlah,
            'keterangan' => $keterangan,
        ]);
    }

    private function angka(string $kunci, string $teks): string
    {
        return 'data-laporan="'.$kunci.'">'.$teks.'<';
    }

    // ---------- Hak akses (SRS 5.1.3 b, d) ----------

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('laporan.laba-rugi'))->assertRedirect('/login');
        $this->get(route('admin.dashboard'))->assertRedirect('/login');
    }

    public function test_kasir_mendapat_403(): void
    {
        $this->actingAs($this->kasir)->get(route('laporan.laba-rugi'))->assertForbidden();
        $this->actingAs($this->kasir)->get(route('laporan.laba-rugi', 'bulanan'))->assertForbidden();
        $this->actingAs($this->kasir)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_sidebar_admin_berisi_laporan_dan_kasir_tidak(): void
    {
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertSee(route('laporan.laba-rugi'), false)
            ->assertSee('Laporan Laba Rugi');

        $this->actingAs($this->kasir)->get(route('kasir.dashboard'))
            ->assertDontSee(route('laporan.laba-rugi'), false);
    }

    // ---------- Dashboard (DashboardView) ----------

    public function test_dashboard_menampilkan_ringkasan_hari_ini(): void
    {
        $this->jual('2026-12-22 08:00:00', ['Aren Latte' => 2]);              // 38.000
        $this->jual('2026-12-22 12:00:00', ['Americano' => 1, 'Sp Pure' => 1], 'QRIS'); // 37.000
        $this->jual('2026-12-21 12:00:00', ['Americano' => 9]);               // kemarin, tidak dihitung

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('omzetHariIni', 75000)
            ->assertViewHas('jumlahTransaksi', 2)
            ->assertSee('data-ringkasan="omzet">Rp 75.000<', false)
            ->assertSee('data-ringkasan="jumlah-transaksi">2<', false)
            ->assertSeeInOrder(['Menu Terlaris', 'Aren Latte', '2 porsi', 'Americano', '1 porsi', 'Sp Pure', '1 porsi'])
            ->assertDontSee('Belum ada data transaksi untuk periode ini');
    }

    public function test_dashboard_kosong_menampilkan_angka_nol_dan_pesan(): void
    {
        $this->jual('2026-12-21 12:00:00', ['Americano' => 1]);

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-ringkasan="omzet">Rp 0<', false)
            ->assertSee('data-ringkasan="jumlah-transaksi">0<', false)
            ->assertSee('data-ringkasan="menu-terlaris-kosong"', false)
            ->assertSee('Belum ada data transaksi untuk periode ini');
    }

    // ---------- Laporan Laba Rugi (LaporanLabaRugiView) ----------

    public function test_laba_rugi_satu_aren_latte_dan_pengeluaran_5000(): void
    {
        // Omzet 19.000 − HPP 6.399 − Biaya 5.000 = Laba 7.601
        $this->jual('2026-12-22 10:00:00', ['Aren Latte' => 1]);
        $this->pengeluaran('2026-12-22', 5000);

        $this->actingAs($this->admin)->get(route('laporan.laba-rugi', 'harian'))
            ->assertOk()
            ->assertViewHas('omzet', 19000)
            ->assertViewHas('hpp', 6399)
            ->assertViewHas('biayaOperasional', 5000)
            ->assertViewHas('labaBersih', 7601)
            ->assertSee($this->angka('omzet', 'Rp 19.000'), false)
            ->assertSee($this->angka('hpp', 'Rp 6.399'), false)
            ->assertSee($this->angka('biaya-operasional', 'Rp 5.000'), false)
            ->assertSee($this->angka('laba-bersih', 'Rp 7.601'), false)
            ->assertSee($this->angka('periode', '22/12/2026'), false)
            ->assertDontSee('Belum ada data transaksi untuk periode ini');
    }

    public function test_laba_rugi_minus_ditampilkan_dengan_tanda_minus(): void
    {
        // 19.000 − 6.399 − 20.000 = −7.399
        $this->jual('2026-12-22 10:00:00', ['Aren Latte' => 1]);
        $this->pengeluaran('2026-12-22', 20000, 'Listrik');

        $this->actingAs($this->admin)->get(route('laporan.laba-rugi'))
            ->assertOk()
            ->assertViewHas('labaBersih', -7399)
            ->assertSee($this->angka('laba-bersih', '−Rp 7.399'), false);
    }

    public function test_periode_tanpa_transaksi_tetapi_ada_pengeluaran(): void
    {
        $this->pengeluaran('2026-12-22', 5000, 'Gas', 'Isi ulang gas');

        $this->actingAs($this->admin)->get(route('laporan.laba-rugi'))
            ->assertOk()
            ->assertSee('Belum ada data transaksi untuk periode ini')
            ->assertSee($this->angka('omzet', 'Rp 0'), false)
            ->assertSee($this->angka('hpp', 'Rp 0'), false)
            ->assertSee($this->angka('biaya-operasional', 'Rp 5.000'), false)
            ->assertSee($this->angka('laba-bersih', '−Rp 5.000'), false)
            ->assertSeeInOrder(['Rincian Biaya Operasional', '22/12/2026', 'Gas', 'Isi ulang gas', 'Rp 5.000']);
    }

    public function test_periode_kosong_sama_sekali(): void
    {
        $this->actingAs($this->admin)->get(route('laporan.laba-rugi'))
            ->assertOk()
            ->assertSee('Belum ada data transaksi untuk periode ini')
            ->assertSee($this->angka('laba-bersih', 'Rp 0'), false)
            ->assertSee('Tidak ada pengeluaran operasional pada periode ini');
    }

    public function test_mingguan_senin_sampai_minggu(): void
    {
        $this->jual('2026-12-20 23:00:00', ['Americano' => 1]);  // Minggu lalu
        $this->jual('2026-12-21 08:00:00', ['Americano' => 1]);  // Senin
        $this->jual('2026-12-22 08:00:00', ['Aren Latte' => 1]); // Selasa
        $this->pengeluaran('2026-12-20', 1000);
        $this->pengeluaran('2026-12-21', 2000);

        $this->actingAs($this->admin)->get(route('laporan.laba-rugi', 'mingguan'))
            ->assertOk()
            ->assertViewHas('omzet', 34000)
            ->assertViewHas('biayaOperasional', 2000)
            ->assertSee($this->angka('periode', '21/12/2026 – 27/12/2026'), false);
    }

    public function test_bulanan_dengan_tanggal_acuan_bulan_lalu(): void
    {
        $this->jual('2026-11-01 08:00:00', ['Americano' => 1]);
        $this->jual('2026-11-30 22:00:00', ['Aren Latte' => 1]);
        $this->jual('2026-12-01 08:00:00', ['Sp Pure' => 1]);
        $this->pengeluaran('2026-11-15', 3000);

        $this->actingAs($this->admin)->get(route('laporan.laba-rugi', ['periode' => 'bulanan', 'tanggal' => '2026-11-10']))
            ->assertOk()
            ->assertViewHas('omzet', 34000)
            ->assertViewHas('hpp', 3470 + 6399)
            ->assertViewHas('biayaOperasional', 3000)
            ->assertViewHas('labaBersih', 34000 - 9869 - 3000)
            ->assertSee($this->angka('periode', '01/11/2026 – 30/11/2026'), false);
    }

    public function test_harian_dengan_tanggal_acuan(): void
    {
        $this->jual('2026-12-20 08:00:00', ['Americano' => 2]);

        $this->actingAs($this->admin)->get(route('laporan.laba-rugi', ['periode' => 'harian', 'tanggal' => '2026-12-20']))
            ->assertOk()
            ->assertViewHas('omzet', 30000)
            ->assertSee('value="2026-12-20"', false);
    }

    public function test_periode_tidak_dikenal_dianggap_harian(): void
    {
        $this->jual('2026-12-22 08:00:00', ['Americano' => 1]);
        $this->jual('2026-12-21 08:00:00', ['Americano' => 1]);

        $this->actingAs($this->admin)->get('/admin/laporan/laba-rugi/tahunan')
            ->assertOk()
            ->assertViewHas('jenisPeriode', 'harian')
            ->assertViewHas('omzet', 15000);
    }

    public function test_tanggal_melebihi_hari_ini_ditolak(): void
    {
        $this->actingAs($this->admin)
            ->get(route('laporan.laba-rugi', ['periode' => 'mingguan', 'tanggal' => '2026-12-23']))
            ->assertRedirect(route('laporan.laba-rugi', 'mingguan'))
            ->assertSessionHasErrors(['tanggal' => 'Tanggal tidak boleh melebihi hari ini']);
    }

    public function test_tanggal_format_salah_ditolak(): void
    {
        foreach (['2026-02-31', '22-12-2026', 'abc'] as $tanggal) {
            $this->actingAs($this->admin)
                ->get(route('laporan.laba-rugi', ['periode' => 'harian', 'tanggal' => $tanggal]))
                ->assertRedirect(route('laporan.laba-rugi', 'harian'))
                ->assertSessionHasErrors(['tanggal' => 'Tanggal wajib diisi']);
        }
    }

    public function test_menu_tanpa_resep_diberi_peringatan_dan_hpp_nol(): void
    {
        $this->jual('2026-12-22 08:00:00', ['Aren Latte' => 1, 'Americano' => 1]);
        Resep::where('id_menu', Menu::where('nama_menu', 'Americano')->value('id_menu'))->delete();

        $this->actingAs($this->admin)->get(route('laporan.laba-rugi'))
            ->assertOk()
            ->assertViewHas('hpp', 6399)
            ->assertSee('HPP Americano dihitung 0 karena belum memiliki resep');
    }

    // ---------- Ekspor PDF (tombolEksporPDF, eksporPDF) ----------

    /**
     * Mengambil teks dari PDF: setiap stream dibuka (gzuncompress jika dikompres dompdf).
     */
    private function teksPdf(string $pdf): string
    {
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $cocok);

        return collect($cocok[1])
            ->map(fn (string $isi) => @gzuncompress($isi) ?: $isi)
            ->implode("\n");
    }

    public function test_tombol_ekspor_pdf_membawa_periode_dan_tanggal(): void
    {
        $this->actingAs($this->admin)
            ->get(route('laporan.laba-rugi', ['periode' => 'mingguan', 'tanggal' => '2026-12-10']))
            ->assertOk()
            ->assertSee('href="'.e(route('laporan.ekspor-pdf', ['periode' => 'mingguan', 'tanggal' => '2026-12-10'])).'"', false)
            ->assertSee('Ekspor PDF');
    }

    public function test_ekspor_pdf_terunduh_dengan_angka_sama_dengan_layar(): void
    {
        $this->jual('2026-12-22 10:00:00', ['Aren Latte' => 1]);
        $this->pengeluaran('2026-12-22', 5000, 'Es Batu', 'Es batu 2 karung');

        $respons = $this->actingAs($this->admin)->get(route('laporan.ekspor-pdf', 'harian'));

        $respons->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('laporan-laba-rugi-harian-2026-12-22.pdf');
        $this->assertStringStartsWith('%PDF-', $respons->getContent());

        $teks = $this->teksPdf($respons->getContent());
        foreach ([
            '(Spera Coffee)', '(Tambak Boyo, Condong Catur)', '(Laporan Laba Rugi Harian)',
            '(Periode: Harian \(22/12/2026\))',
            '(Rp 19.000)', '(Rp 6.399)', '(Rp 5.000)', '(Rp 7.601)',
            '(Rincian Biaya Operasional)', '(Es batu 2 karung)',
            'HPP dihitung dari resep dan harga beli saat ini.',
            '(Dicetak: 22/12/2026 21:00 WIB)',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $teks);
        }
        $this->assertStringNotContainsString('Belum ada data transaksi untuk periode ini', $teks);
    }

    public function test_ekspor_pdf_laba_minus_memakai_tanda_minus_biasa(): void
    {
        $this->jual('2026-12-22 10:00:00', ['Aren Latte' => 1]);
        $this->pengeluaran('2026-12-22', 20000, 'Listrik');

        $teks = $this->teksPdf($this->actingAs($this->admin)->get(route('laporan.ekspor-pdf', 'harian'))->getContent());

        $this->assertStringContainsString('(-Rp 7.399)', $teks);
        // "−" (U+2212) tidak ada di font Helvetica bawaan; tidak boleh dipakai
        $this->assertStringNotContainsString("\u{2212}", $teks);
        $this->assertStringNotContainsString('(?Rp', $teks);
    }

    public function test_ekspor_pdf_periode_kosong_dan_tanggal_acuan(): void
    {
        $this->pengeluaran('2026-11-15', 5000, 'Gas');

        $respons = $this->actingAs($this->admin)
            ->get(route('laporan.ekspor-pdf', ['periode' => 'bulanan', 'tanggal' => '2026-11-10']));

        $respons->assertOk()->assertDownload('laporan-laba-rugi-bulanan-2026-11-01-sd-2026-11-30.pdf');
        $teks = $this->teksPdf($respons->getContent());
        $this->assertStringContainsString('(Belum ada data transaksi untuk periode ini)', $teks);
        $this->assertStringContainsString('(Periode: Bulanan \(01/11/2026 - 30/11/2026\))', $teks);
        $this->assertStringContainsString('(-Rp 5.000)', $teks);
    }

    public function test_ekspor_pdf_peringatan_menu_tanpa_resep(): void
    {
        $this->jual('2026-12-22 08:00:00', ['Americano' => 1]);
        Resep::where('id_menu', Menu::where('nama_menu', 'Americano')->value('id_menu'))->delete();

        $teks = $this->teksPdf($this->actingAs($this->admin)->get(route('laporan.ekspor-pdf', 'harian'))->getContent());

        $this->assertStringContainsString('HPP Americano dihitung 0 karena belum memiliki resep', $teks);
        $this->assertStringContainsString('(Tidak ada pengeluaran operasional pada periode ini)', $teks);
    }

    public function test_ekspor_pdf_tanggal_salah_ditolak(): void
    {
        $this->actingAs($this->admin)
            ->get(route('laporan.ekspor-pdf', ['periode' => 'harian', 'tanggal' => '2026-12-23']))
            ->assertRedirect(route('laporan.laba-rugi', 'harian'))
            ->assertSessionHasErrors(['tanggal' => 'Tanggal tidak boleh melebihi hari ini']);

        $this->actingAs($this->admin)
            ->get(route('laporan.ekspor-pdf', ['periode' => 'mingguan', 'tanggal' => '2026-02-31']))
            ->assertRedirect(route('laporan.laba-rugi', 'mingguan'))
            ->assertSessionHasErrors(['tanggal' => 'Tanggal wajib diisi']);
    }

    public function test_ekspor_pdf_hak_akses(): void
    {
        $this->get(route('laporan.ekspor-pdf', 'harian'))->assertRedirect('/login');
        $this->actingAs($this->kasir)->get(route('laporan.ekspor-pdf', 'harian'))->assertForbidden();
    }

    public function test_ekspor_pdf_jalan_tanpa_folder_storage_fonts(): void
    {
        // Seperti hosting baru: folder font dompdf belum ada dan tidak dibuat
        $folder = storage_path('framework/testing/font-tidak-ada');
        config(['dompdf.options.font_dir' => $folder, 'dompdf.options.font_cache' => $folder]);
        $this->assertDirectoryDoesNotExist($folder);

        $this->jual('2026-12-22 10:00:00', ['Aren Latte' => 1]);

        $respons = $this->actingAs($this->admin)->get(route('laporan.ekspor-pdf', 'harian'));

        $respons->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('(Rp 19.000)', $this->teksPdf($respons->getContent()));
        $this->assertDirectoryDoesNotExist($folder);
    }

    public function test_ekspor_pdf_jalan_saat_folder_public_dipindah_seperti_hosting(): void
    {
        // Seperti hosting: kode di app_spera/ tanpa folder public, folder publik = htdocs/
        // (htdocs/index.php memanggil usePublicPath). base_path('public') tidak boleh dipakai dompdf.
        $tmp = storage_path('framework/testing/hosting-'.uniqid());
        mkdir($tmp.'/htdocs', 0777, true);
        mkdir($tmp.'/app_spera', 0777, true);

        try {
            $this->app->setBasePath($tmp.'/app_spera');
            $this->app->usePublicPath($tmp.'/htdocs');
            $this->assertDirectoryDoesNotExist(base_path('public'));

            $this->jual('2026-12-22 10:00:00', ['Aren Latte' => 1]);

            $respons = $this->actingAs($this->admin)->get(route('laporan.ekspor-pdf', 'harian'));

            $respons->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $respons->getContent());
            $this->assertStringContainsString('(Rp 19.000)', $this->teksPdf($respons->getContent()));
            $this->assertSame(realpath($tmp.'/htdocs'), realpath(config('dompdf.public_path')));
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($tmp);
        }
    }

    public function test_ekspor_pdf_satu_bulan_ramai_selesai_maksimal_3_detik(): void
    {
        // SRS 5.1.2.1 d. Data uji: 1–22 Des × 40 transaksi (= 880, 3 menu per transaksi) + 60 pengeluaran
        $menu = Menu::whereIn('nama_menu', ['Aren Latte', 'Americano', 'Sp Pure'])->get();
        $baris = [];
        for ($hari = 1; $hari <= 22; $hari++) {
            for ($n = 0; $n < 40; $n++) {
                $transaksi = Transaksi::create([
                    'id_user' => $this->kasir->id_user,
                    'tanggal' => sprintf('2026-12-%02d %02d:%02d:00', $hari, 8 + intdiv($n, 4), ($n % 4) * 15),
                    'total' => 56000,
                    'metode_pembayaran' => 'Tunai',
                ]);
                foreach ($menu as $m) {
                    $baris[] = ['id_transaksi' => $transaksi->id_transaksi, 'id_menu' => $m->id_menu,
                        'jumlah' => 1, 'harga' => $m->harga, 'subtotal' => $m->harga];
                }
            }
        }
        foreach (array_chunk($baris, 500) as $potongan) {
            DetailTransaksi::insert($potongan);
        }
        for ($i = 1; $i <= 60; $i++) {
            $this->pengeluaran(sprintf('2026-12-%02d', ($i % 22) + 1), 1000 * $i, 'Lain-lain', 'Pengeluaran ke-'.$i);
        }

        $mulai = microtime(true);
        $respons = $this->actingAs($this->admin)
            ->get(route('laporan.ekspor-pdf', 'bulanan'));
        $detik = microtime(true) - $mulai;

        $respons->assertOk()->assertHeader('Content-Type', 'application/pdf');
        fwrite(STDERR, sprintf("\n[waktu ekspor PDF bulanan: %.3f detik]\n", $detik));
        $this->assertLessThan(3.0, $detik);
    }

    public function test_keterangan_pengeluaran_berisi_html_di_escape(): void
    {
        $this->pengeluaran('2026-12-22', 5000, 'Lain-lain', '<script>alert(1)</script>');

        $this->actingAs($this->admin)->get(route('laporan.laba-rugi'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    // ---------- S3-04: kasus batas dan basis path (docs/PENGUJIAN.md Sprint 3) ----------

    public function test_tanggal_acuan_kosong_dan_hari_ini_diterima(): void
    {
        $this->jual('2026-12-22 08:00:00', ['Americano' => 1]);
        $this->jual('2026-12-21 08:00:00', ['Americano' => 1]);

        foreach (['?tanggal=', '?tanggal=2026-12-22'] as $query) {
            $this->actingAs($this->admin)->get(route('laporan.laba-rugi', 'harian').$query)
                ->assertOk()
                ->assertSessionHasNoErrors()
                ->assertViewHas('omzet', 15000)
                ->assertSee($this->angka('periode', '22/12/2026'), false);
        }
    }

    public function test_mingguan_tanggal_acuan_hari_minggu(): void
    {
        $this->jual('2026-12-13 23:59:59', ['Americano' => 1]);  // Minggu sebelumnya
        $this->jual('2026-12-14 00:00:00', ['Americano' => 1]);  // Senin
        $this->jual('2026-12-20 23:59:59', ['Aren Latte' => 1]); // Minggu = tanggal acuan
        $this->jual('2026-12-21 00:00:00', ['Americano' => 1]);  // Senin berikutnya

        $this->actingAs($this->admin)
            ->get(route('laporan.laba-rugi', ['periode' => 'mingguan', 'tanggal' => '2026-12-20']))
            ->assertOk()
            ->assertViewHas('omzet', 34000)
            ->assertSee($this->angka('periode', '14/12/2026 – 20/12/2026'), false);
    }

    public function test_ekspor_pdf_periode_tidak_dikenal_dianggap_harian(): void
    {
        $this->jual('2026-12-22 10:00:00', ['Aren Latte' => 1]);
        $this->jual('2026-12-21 10:00:00', ['Americano' => 1]);

        $respons = $this->actingAs($this->admin)->get('/admin/laporan/laba-rugi/tahunan/pdf');

        $respons->assertOk()->assertDownload('laporan-laba-rugi-harian-2026-12-22.pdf');
        $teks = $this->teksPdf($respons->getContent());
        $this->assertStringContainsString('(Laporan Laba Rugi Harian)', $teks);
        $this->assertStringContainsString('(Rp 19.000)', $teks);
        $this->assertStringNotContainsString('(Rp 34.000)', $teks);
    }

    /**
     * Basis path hitungLabaBersih() jalur 2–4: satu bagian belum dihitung sebelumnya
     * (method privat, dipanggil lewat ReflectionMethod). Jalur 1 dibuktikan lewat route.
     */
    public static function dataBagianBelumDihitung(): array
    {
        return [
            'omzet belum dihitung' => [['hitungHPP', 'hitungBiayaOperasional']],
            'hpp belum dihitung' => [['hitungOmzet', 'hitungBiayaOperasional']],
            'biaya operasional belum dihitung' => [['hitungOmzet', 'hitungHPP']],
        ];
    }

    #[DataProvider('dataBagianBelumDihitung')]
    public function test_hitung_laba_bersih_menghitung_bagian_yang_belum_ada(array $sudahDihitung): void
    {
        // 19.000 − 6.399 − 5.000 = 7.601
        $this->jual('2026-12-22 10:00:00', ['Aren Latte' => 1]);
        $this->pengeluaran('2026-12-22', 5000);

        $periode = CarbonPeriod::create('2026-12-22', '2026-12-22');
        $controller = new LaporanController;

        foreach ($sudahDihitung as $method) {
            (new \ReflectionMethod($controller, $method))->invoke($controller, $periode);
        }

        $this->assertSame(7601, (new \ReflectionMethod($controller, 'hitungLabaBersih'))->invoke($controller, $periode));
    }
}
