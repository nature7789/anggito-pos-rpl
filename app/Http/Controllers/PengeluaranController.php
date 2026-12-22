<?php

namespace App\Http\Controllers;

use App\Models\PengeluaranOperasional;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * Pencatatan Pengeluaran Operasional (SCP-005 c), sesuai class diagram SRS 4.5.2.5
 * dan sequence 4.6.5. Hanya untuk Admin/Pemilik. Tidak ada ubah/hapus (keputusan Ridho).
 */
class PengeluaranController extends Controller
{
    /**
     * Hasil validasi terakhir dari validasiInput(): menyimpan pesan error dan data valid.
     */
    private ?Validator $validator = null;

    /**
     * Form pengeluaran (PengeluaranView::tampilkanFormPengeluaran).
     */
    public function create(): View
    {
        return view('pengeluaran.create', [
            'daftarKategori' => PengeluaranOperasional::KATEGORI,
        ]);
    }

    /**
     * Menyimpan pengeluaran. Tidak valid → kembali ke form dengan pesan error dan isian lama.
     */
    public function store(Request $request): RedirectResponse
    {
        if (! $this->validasiInput($request)) {
            return back()->withErrors($this->validator)->withInput();
        }

        $pengeluaran = new PengeluaranOperasional($this->validator->validated());
        $pengeluaran->id_user = $request->user()->id_user;
        $pengeluaran->simpan();

        return redirect()->route('pengeluaran.create')->with('success', 'Pengeluaran berhasil dicatat');
    }

    /**
     * Memeriksa input pengeluaran (SRS 6.1 e.3–4, 6.2 e.3). Mengembalikan true jika semua valid.
     */
    private function validasiInput(Request $request): bool
    {
        $pesanNominal = 'Nominal harus berupa angka positif';
        $pesanTanggal = 'Tanggal wajib diisi';

        $this->validator = ValidatorFacade::make($request->all(), [
            'kategori' => ['required', Rule::in(PengeluaranOperasional::KATEGORI)],
            // Batas atas = batas kolom int unsigned
            'jumlah' => ['required', 'integer', 'min:1', 'max:4294967295'],
            // bail: format salah / tanggal tidak ada (31/02) cukup satu pesan.
            // "today" mengikuti zona waktu aplikasi (Asia/Jakarta)
            'tanggal' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'kategori.required' => 'Kategori wajib dipilih',
            'kategori.in' => 'Kategori wajib dipilih',
            'jumlah.required' => $pesanNominal,
            'jumlah.integer' => $pesanNominal,
            'jumlah.min' => $pesanNominal,
            'jumlah.max' => $pesanNominal,
            'tanggal.required' => $pesanTanggal,
            'tanggal.date_format' => $pesanTanggal,
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melebihi hari ini',
            'keterangan.string' => 'Keterangan maksimal 255 karakter',
            'keterangan.max' => 'Keterangan maksimal 255 karakter',
        ]);

        return $this->validator->passes();
    }
}
