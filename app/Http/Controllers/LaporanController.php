<?php

namespace App\Http\Controllers;

use App\Models\DetailTransaksi;
use App\Models\PengeluaranOperasional;
use App\Models\Transaksi;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Laporan & Keuangan (SCP-005 d–f), sesuai class diagram SRS 4.5.2.5 dan sequence 4.6.5.
 * Hanya untuk Admin/Pemilik. Laba Bersih = Omzet − HPP − Biaya Operasional.
 *
 * "periode" pada function hitung* dan model = CarbonPeriod (tanggal awal s.d. akhir).
 * "periode" pada labaRugi() dan eksporPDF() = teks harian | mingguan | bulanan dari URL.
 */
class LaporanController extends Controller
{
    /**
     * Pilihan periode laporan (pilihPeriode di LaporanLabaRugiView).
     */
    public const PERIODE = [
        'harian' => 'Harian',
        'mingguan' => 'Mingguan',
        'bulanan' => 'Bulanan',
    ];

    /**
     * Transaksi periode dari hitungOmzet() terakhir, dipakai untuk jumlah transaksi.
     */
    private ?Collection $transaksi = null;

    /**
     * Hasil hitung terakhir, dipakai ulang hitungLabaBersih() agar tidak dihitung dua kali.
     */
    private ?int $omzet = null;

    private ?int $hpp = null;

    private ?int $biayaOperasional = null;

    /**
     * Dashboard Admin (DashboardView): omzet hari ini, jumlah transaksi, menu terlaris.
     */
    public function dashboard(): View
    {
        $periode = $this->buatPeriode('harian', CarbonImmutable::today());
        $omzetHariIni = $this->hitungOmzet($periode);

        return view('dashboard.admin', [
            'omzetHariIni' => $omzetHariIni,
            'jumlahTransaksi' => $this->transaksi->count(),
            'menuTerlaris' => DetailTransaksi::getMenuTerlaris($periode),
        ]);
    }

    /**
     * Laporan laba rugi (LaporanLabaRugiView). Tanggal acuan dari ?tanggal=Y-m-d (kosong = hari ini).
     * Periode yang tidak dikenal dianggap harian.
     */
    public function labaRugi(string $periode = 'harian'): View|RedirectResponse
    {
        $jenis = $this->jenisPeriode($periode);
        $tanggalAcuan = $this->tanggalAcuan($jenis);

        if ($tanggalAcuan instanceof RedirectResponse) {
            return $tanggalAcuan;
        }

        return view('laporan.laba-rugi', $this->dataLaporan($jenis, $tanggalAcuan));
    }

    /**
     * Ekspor laporan laba rugi ke PDF (SCP-005 f). Memakai dataLaporan() yang sama dengan
     * halaman laporan, jadi periode, tanggal acuan, angka, dan pesan selalu sama dengan layar.
     */
    public function eksporPDF(string $periode): Response|RedirectResponse
    {
        $jenis = $this->jenisPeriode($periode);
        $tanggalAcuan = $this->tanggalAcuan($jenis);

        if ($tanggalAcuan instanceof RedirectResponse) {
            return $tanggalAcuan;
        }

        $data = $this->dataLaporan($jenis, $tanggalAcuan);
        $data['waktuCetak'] = now();

        $namaFile = 'laporan-laba-rugi-'.$jenis.'-'.$data['awal']->toDateString()
            .($data['awal']->equalTo($data['akhir']) ? '' : '-sd-'.$data['akhir']->toDateString())
            .'.pdf';

        return Pdf::loadView('laporan.pdf', $data)->setPaper('a4')->download($namaFile);
    }

    /**
     * Periode yang tidak dikenal dianggap harian.
     */
    private function jenisPeriode(string $periode): string
    {
        return array_key_exists($periode, self::PERIODE) ? $periode : 'harian';
    }

    /**
     * Tanggal acuan dari ?tanggal=Y-m-d (kosong = hari ini). Tanggal salah atau melebihi hari ini
     * diarahkan ke laporan hari ini (tanpa ?tanggal, agar tidak berulang) dengan pesan error.
     */
    private function tanggalAcuan(string $jenis): CarbonImmutable|RedirectResponse
    {
        $validator = Validator::make(request()->only('tanggal'), [
            'tanggal' => ['bail', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], [
            'tanggal.date_format' => 'Tanggal wajib diisi',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melebihi hari ini',
        ]);

        if ($validator->fails()) {
            return redirect()->route('laporan.laba-rugi', $jenis)->withErrors($validator);
        }

        $tanggal = $validator->validated()['tanggal'] ?? null;

        return $tanggal
            ? CarbonImmutable::createFromFormat('Y-m-d', $tanggal)->startOfDay()
            : CarbonImmutable::today();
    }

    /**
     * Omzet = jumlah total transaksi dalam periode.
     */
    private function hitungOmzet(CarbonPeriod $periode): int
    {
        $this->transaksi = Transaksi::getByPeriode($periode);

        return $this->omzet = (int) $this->transaksi->sum('total');
    }

    /**
     * HPP dari resep × harga beli bahan saat ini, sudah dibulatkan ke rupiah.
     */
    private function hitungHPP(CarbonPeriod $periode): int
    {
        return $this->hpp = DetailTransaksi::hitungHPP($periode);
    }

    /**
     * Biaya operasional = total pengeluaran operasional dalam periode.
     */
    private function hitungBiayaOperasional(CarbonPeriod $periode): int
    {
        return $this->biayaOperasional = PengeluaranOperasional::getTotal($periode);
    }

    /**
     * Laba Bersih = Omzet − HPP − Biaya Operasional (boleh negatif = rugi).
     */
    private function hitungLabaBersih(CarbonPeriod $periode): int
    {
        return ($this->omzet ?? $this->hitungOmzet($periode))
            - ($this->hpp ?? $this->hitungHPP($periode))
            - ($this->biayaOperasional ?? $this->hitungBiayaOperasional($periode));
    }

    /**
     * Data laporan laba rugi, urut sesuai sequence 4.6.5. Dipakai halaman laporan dan ekspor PDF,
     * sehingga angkanya selalu sama.
     */
    private function dataLaporan(string $jenis, CarbonInterface $tanggalAcuan): array
    {
        $periode = $this->buatPeriode($jenis, $tanggalAcuan);

        $omzet = $this->hitungOmzet($periode);
        $hpp = $this->hitungHPP($periode);
        $biayaOperasional = $this->hitungBiayaOperasional($periode);

        return [
            'jenisPeriode' => $jenis,
            'tanggalAcuan' => $tanggalAcuan,
            'awal' => $periode->getStartDate(),
            'akhir' => $periode->getEndDate(),
            'adaTransaksi' => $this->transaksi->isNotEmpty(),
            'omzet' => $omzet,
            'hpp' => $hpp,
            'biayaOperasional' => $biayaOperasional,
            'labaBersih' => $this->hitungLabaBersih($periode),
            'daftarPengeluaran' => PengeluaranOperasional::getByPeriode($periode),
            'menuTanpaResep' => DetailTransaksi::getMenuTerjualTanpaResep($periode),
        ];
    }

    /**
     * Harian = tanggal acuan; Mingguan = Senin–Minggu yang memuat tanggal acuan;
     * Bulanan = tanggal 1 s.d. akhir bulan tanggal acuan.
     */
    private function buatPeriode(string $jenis, CarbonInterface $tanggalAcuan): CarbonPeriod
    {
        $tanggal = CarbonImmutable::instance($tanggalAcuan)->startOfDay();

        [$awal, $akhir] = match ($jenis) {
            'mingguan' => [$tanggal->startOfWeek(CarbonInterface::MONDAY), $tanggal->endOfWeek(CarbonInterface::SUNDAY)->startOfDay()],
            'bulanan' => [$tanggal->startOfMonth(), $tanggal->endOfMonth()->startOfDay()],
            default => [$tanggal, $tanggal],
        };

        return CarbonPeriod::create($awal, $akhir);
    }
}
