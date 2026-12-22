<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Models\TutupKasir;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Tutup Kasir (SCP-005 a–b), sesuai class diagram SRS 4.5.2.5 dan sequence 4.6.5.
 * Hanya untuk Admin/Pemilik. Satu tutup kasir per tanggal (keputusan C1).
 */
class TutupKasirController extends Controller
{
    /**
     * Total tunai menurut sistem dari perhitungan terakhir hitungTotalTunaiIdeal().
     */
    private ?int $totalKas = null;

    /**
     * Data tutup kasir yang sedang disimpan, dipakai catatAnomali().
     */
    private ?TutupKasir $tutupKasir = null;

    /**
     * Halaman Tutup Kasir (TutupKasirView): total tunai ideal + form uang fisik,
     * atau data tutup kasir hari ini jika sudah dilakukan.
     */
    public function index(): View
    {
        return view('tutup-kasir.index', [
            'tutupKasir' => TutupKasir::getByTanggal(today()->toDateString()),
            'totalTunaiIdeal' => $this->hitungTotalTunaiIdeal(),
        ]);
    }

    /**
     * Total uang tunai yang seharusnya ada di laci hari ini (SCP-005 a).
     */
    public function hitungTotalTunaiIdeal(): int
    {
        return $this->totalKas = Transaksi::getTotalTunai(today()->toDateString());
    }

    /**
     * Selisih = uang fisik − total kas (SRS 6.1 e.1). Positif = lebih, negatif = kurang.
     */
    public function hitungSelisih(int $uangFisik): int
    {
        return $uangFisik - ($this->totalKas ?? $this->hitungTotalTunaiIdeal());
    }

    /**
     * Menyimpan tutup kasir hari ini. total_kas dan selisih selalu dihitung ulang di server,
     * tidak diambil dari form.
     */
    public function simpan(Request $request): RedirectResponse
    {
        $tanggal = today()->toDateString();

        if (TutupKasir::getByTanggal($tanggal)) {
            return redirect()->route('tutup-kasir.index')
                ->with('warning', 'Tutup kasir hari ini sudah dilakukan');
        }

        // SRS 6.2 e.1: uang fisik wajib diisi dan berupa angka (bulat, tidak negatif).
        // Batas atas = batas kolom selisih (INT bertanda), agar selisih selalu muat
        $pesanAngka = 'Uang fisik harus berupa angka';
        $request->validate([
            'uang_fisik' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ], [
            'uang_fisik.required' => 'Uang fisik wajib diisi',
            'uang_fisik.integer' => $pesanAngka,
            'uang_fisik.min' => $pesanAngka,
            'uang_fisik.max' => $pesanAngka,
        ]);

        $uangFisik = (int) $request->input('uang_fisik');
        $totalKas = $this->hitungTotalTunaiIdeal();
        $selisih = $this->hitungSelisih($uangFisik);
        $selisihBesar = $this->cekSelisihBesar($selisih);

        // SRS 6.2 e.2: keterangan wajib jika selisih lebih dari 10%
        $request->validate([
            'keterangan' => [$selisihBesar ? 'required' : 'nullable', 'string', 'max:16000'],
        ], [
            'keterangan.required' => 'Keterangan wajib diisi karena selisih lebih dari 10%',
            'keterangan.string' => 'Keterangan wajib diisi karena selisih lebih dari 10%',
            'keterangan.max' => 'Keterangan maksimal 16.000 karakter',
        ]);

        $this->tutupKasir = new TutupKasir([
            'id_user' => $request->user()->id_user,
            'tanggal' => $tanggal,
            'total_kas' => $totalKas,
            'uang_fisik' => $uangFisik,
            'selisih' => $selisih,
            'keterangan' => $request->input('keterangan'),
        ]);

        // Dicatat hanya setelah keterangan lolos validasi, agar percobaan yang ditolak tidak ikut
        if ($selisihBesar) {
            $this->catatAnomali();
        }

        $this->tutupKasir->simpan();

        return redirect()->route('tutup-kasir.index')->with('success', 'Tutup kasir berhasil disimpan');
    }

    /**
     * True jika selisih lebih dari 10% total kas. Dibandingkan tanpa pembagian
     * (|selisih| × 10 > total kas), sehingga total kas 0 tidak menimbulkan pembagian nol
     * dan selisih apa pun saat total kas 0 termasuk anomali (keputusan C3).
     */
    private function cekSelisihBesar(int $selisih): bool
    {
        return abs($selisih) * 10 > ($this->totalKas ?? $this->hitungTotalTunaiIdeal());
    }

    /**
     * Mencatat anomali ke log aplikasi (storage/logs/laravel.log) untuk audit pemilik
     * (SRS 5.1.3 f). Tabel tutup_kasir tidak punya kolom anomali (keputusan C2).
     */
    private function catatAnomali(): void
    {
        Log::warning('Anomali tutup kasir: selisih lebih dari 10%', [
            'tanggal' => $this->tutupKasir->tanggal->toDateString(),
            'id_user' => $this->tutupKasir->id_user,
            'total_kas' => $this->tutupKasir->total_kas,
            'uang_fisik' => $this->tutupKasir->uang_fisik,
            'selisih' => $this->tutupKasir->selisih,
            'keterangan' => $this->tutupKasir->keterangan,
        ]);
    }
}
