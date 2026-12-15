<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\Resep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * Mengelola Data Bahan Baku (SCP-004), sesuai class diagram SRS 4.5.2.4.
 * Form tambah/ubah (FormBahanBakuView) berupa modal di halaman daftar,
 * sehingga controller ini tidak memiliki create() dan edit().
 */
class BahanBakuController extends Controller
{
    /**
     * Hasil validasi terakhir dari validasiInput(): menyimpan pesan error dan data valid.
     */
    private ?Validator $validator = null;

    /**
     * Daftar bahan baku beserta stoknya (DaftarBahanBakuView).
     */
    public function index(): View
    {
        return view('bahan-baku.index', [
            'daftarBahan' => BahanBaku::getAll(),
        ]);
    }

    /**
     * Menyimpan bahan baku baru.
     */
    public function store(Request $request): RedirectResponse
    {
        if (! $this->validasiInput($request)) {
            return back()->withErrors($this->validator)->withInput();
        }

        $bahan = new BahanBaku($this->validator->validated());
        $bahan->simpan();

        $redirect = redirect()->route('bahan-baku.index')
            ->with('success', 'Data bahan baku berhasil disimpan');

        // Stok awal ≤ stok minimum: tampilkan peringatan kuning (use case 4.3.4 langkah 5–6)
        if ($this->cekStokMinimum($bahan)) {
            $redirect->with('warning', "Stok {$bahan->nama_bahan} menipis, segera belanja!");
        }

        return $redirect;
    }

    /**
     * Menyimpan perubahan bahan baku, termasuk penambahan stok (restock).
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $bahan = BahanBaku::findOrFail($id);

        if (! $this->validasiInput($request)) {
            return back()->withErrors($this->validator)->withInput();
        }

        $bahan->fill($this->validator->validated());
        $bahan->ubah();

        $redirect = redirect()->route('bahan-baku.index')
            ->with('success', 'Data bahan baku berhasil disimpan');

        if ($this->cekStokMinimum($bahan)) {
            $redirect->with('warning', "Stok {$bahan->nama_bahan} menipis, segera belanja!");
        }

        return $redirect;
    }

    /**
     * Menghapus bahan baku yang tidak dipakai di resep mana pun.
     */
    public function destroy(string $id): RedirectResponse
    {
        $bahan = BahanBaku::findOrFail($id);

        if ($this->cekPenggunaanDiResep($id)) {
            $namaMenu = Resep::getByBahan($id)->pluck('menu.nama_menu')->unique()->sort()->join(', ');

            return redirect()->route('bahan-baku.index')
                ->with('warning', "Bahan baku tidak dapat dihapus karena masih digunakan pada resep {$namaMenu}. Hapus resep terlebih dahulu.");
        }

        $bahan->hapus();

        return redirect()->route('bahan-baku.index')->with('success', 'Bahan baku berhasil dihapus');
    }

    /**
     * Memeriksa input form bahan baku (SRS 6.1 d, 6.2 d). Mengembalikan true jika semua valid.
     * Pesan error dan data valid disimpan di $this->validator untuk dipakai store/update.
     */
    private function validasiInput(Request $request): bool
    {
        // Saat ubah, route membawa {id}; saat tambah, nilainya null
        $id = $request->route('id');

        $pesanStok = 'Stok harus berupa angka positif';
        $pesanHarga = 'Harga beli harus berupa angka positif';

        // Batas atas = batas kolom decimal(10,2) dan int unsigned, mencegah error database
        $aturanStok = ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'];

        $this->validator = ValidatorFacade::make($request->all(), [
            'nama_bahan' => ['required', 'string', 'max:50', Rule::unique('bahan_baku', 'nama_bahan')->ignore($id, 'id_bahan_baku')],
            'satuan' => ['required', Rule::in(['gram', 'ml', 'pcs'])],
            'stok' => $aturanStok,
            'stok_minimum' => $aturanStok,
            'harga_beli' => ['required', 'integer', 'min:1', 'max:4294967295'],
        ], [
            'nama_bahan.required' => 'Nama bahan wajib diisi',
            'nama_bahan.string' => 'Nama bahan wajib diisi',
            'nama_bahan.max' => 'Nama bahan maksimal 50 karakter',
            'nama_bahan.unique' => 'Nama bahan sudah digunakan',
            'satuan.required' => 'Satuan wajib dipilih',
            'satuan.in' => 'Satuan wajib dipilih',
            'stok.required' => $pesanStok,
            'stok.numeric' => $pesanStok,
            'stok.decimal' => $pesanStok,
            'stok.min' => $pesanStok,
            'stok.max' => $pesanStok,
            'stok_minimum.required' => $pesanStok,
            'stok_minimum.numeric' => $pesanStok,
            'stok_minimum.decimal' => $pesanStok,
            'stok_minimum.min' => $pesanStok,
            'stok_minimum.max' => $pesanStok,
            'harga_beli.required' => $pesanHarga,
            'harga_beli.integer' => $pesanHarga,
            'harga_beli.min' => $pesanHarga,
            'harga_beli.max' => $pesanHarga,
        ]);

        return $this->validator->passes();
    }

    /**
     * True jika stok bahan sudah mencapai atau di bawah stok minimum.
     */
    private function cekStokMinimum(BahanBaku $bahan): bool
    {
        return $bahan->isStokMenipis();
    }

    /**
     * True jika bahan baku masih dipakai di resep menu mana pun (Aktif maupun Hidden).
     */
    private function cekPenggunaanDiResep(string $id): bool
    {
        return Resep::getByBahan($id)->isNotEmpty();
    }
}
