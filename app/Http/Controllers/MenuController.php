<?php

namespace App\Http\Controllers;

use App\Models\DetailTransaksi;
use App\Models\KategoriMenu;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * Mengelola Data Menu (SCP-003), sesuai class diagram SRS 4.5.2.3.
 */
class MenuController extends Controller
{
    /**
     * Hasil validasi terakhir dari validasiInput(): menyimpan pesan error dan data valid.
     */
    private ?Validator $validator = null;

    /**
     * Daftar menu (DaftarMenuView).
     */
    public function index(): View
    {
        return view('menu.index', [
            'daftarMenu' => Menu::getAll(),
        ]);
    }

    /**
     * Form tambah menu (FormMenuView, tampilkanFormTambah).
     */
    public function create(): View
    {
        return view('menu.form', [
            'menu' => null,
            'daftarKategori' => KategoriMenu::getAll(),
        ]);
    }

    /**
     * Menyimpan menu baru beserta gambarnya.
     */
    public function store(Request $request): RedirectResponse
    {
        if (! $this->validasiInput($request)) {
            return back()->withErrors($this->validator)->withInput();
        }

        $data = $this->validator->validated();
        // File disimpan di storage/app/public/menu, nama file acak dari Laravel
        $data['gambar'] = $request->file('gambar')->store('menu', 'public');

        $menu = new Menu($data);
        $menu->simpan();

        return redirect()->route('menu.index')->with('success', 'Menu berhasil ditambahkan');
    }

    /**
     * Form ubah menu terisi data lama (FormMenuView, tampilkanFormEdit).
     */
    public function edit(string $id): View
    {
        return view('menu.form', [
            'menu' => Menu::cariById($id),
            'daftarKategori' => KategoriMenu::getAll(),
        ]);
    }

    /**
     * Menyimpan perubahan menu. Gambar boleh tidak diganti.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $menu = Menu::cariById($id);

        if (! $this->validasiInput($request)) {
            return back()->withErrors($this->validator)->withInput();
        }

        $data = $this->validator->validated();
        $gambarLama = $menu->gambar;

        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('menu', 'public');
        } else {
            unset($data['gambar']);
        }

        $menu->fill($data);
        $menu->ubah();

        // File lama dihapus terakhir, setelah data baru berhasil disimpan
        if (isset($data['gambar']) && $gambarLama) {
            Storage::disk('public')->delete($gambarLama);
        }

        return redirect()->route('menu.index')->with('success', 'Menu berhasil diupdate');
    }

    /**
     * Menghapus menu. Menu yang sudah pernah terjual tidak dihapus, tetapi diubah
     * menjadi Hidden (sequence diagram 4.6.3, SRS 5.1.3 e).
     */
    public function destroy(string $id): RedirectResponse
    {
        $menu = Menu::cariById($id);

        if ($this->cekRiwayatTransaksi($id)) {
            $this->ubahStatusHidden($id);

            return redirect()->route('menu.index')
                ->with('warning', "Menu tidak dapat dihapus karena masih ada di riwayat transaksi. Status menu diubah menjadi 'Hidden'.");
        }

        $menu->hapus();

        return redirect()->route('menu.index')->with('success', 'Menu berhasil dihapus');
    }

    /**
     * Memeriksa input form menu (SRS 6.2 c). Mengembalikan true jika semua valid.
     * Pesan error dan data valid disimpan di $this->validator untuk dipakai store/update.
     */
    private function validasiInput(Request $request): bool
    {
        // Saat ubah, route membawa {id}; saat tambah, nilainya null
        $id = $request->route('id');

        $pesanHarga = 'Harga harus berupa angka positif';
        $pesanGambar = 'Format gambar harus JPG/PNG maksimal 2 MB';

        $this->validator = ValidatorFacade::make($request->all(), [
            'nama_menu' => ['required', 'string', 'max:50', Rule::unique('menu', 'nama_menu')->ignore($id, 'id_menu')],
            'id_kategori' => ['required', 'integer', Rule::exists('kategori_menu', 'id_kategori')],
            // Batas atas = batas kolom int unsigned, mencegah error database
            'harga' => ['required', 'integer', 'min:1', 'max:4294967295'],
            // Wajib saat tambah, boleh kosong saat ubah
            'gambar' => [$id ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'status' => ['required', Rule::in(['Aktif', 'Hidden'])],
        ], [
            'nama_menu.required' => 'Nama menu wajib diisi',
            'nama_menu.string' => 'Nama menu wajib diisi',
            'nama_menu.max' => 'Nama menu maksimal 50 karakter',
            'nama_menu.unique' => 'Nama menu sudah digunakan',
            'id_kategori.required' => 'Kategori wajib dipilih',
            'id_kategori.integer' => 'Kategori wajib dipilih',
            'id_kategori.exists' => 'Kategori wajib dipilih',
            'harga.required' => $pesanHarga,
            'harga.integer' => $pesanHarga,
            'harga.min' => $pesanHarga,
            'harga.max' => $pesanHarga,
            'gambar.required' => 'Gambar wajib diunggah',
            'gambar.file' => $pesanGambar,
            'gambar.uploaded' => $pesanGambar,
            'gambar.mimes' => $pesanGambar,
            'gambar.max' => $pesanGambar,
            'status.required' => 'Status wajib dipilih',
            'status.in' => 'Status wajib dipilih',
        ]);

        return $this->validator->passes();
    }

    /**
     * True jika menu sudah pernah tercatat di detail transaksi.
     */
    private function cekRiwayatTransaksi(string $id): bool
    {
        return DetailTransaksi::cekMenuDipakai($id);
    }

    /**
     * Mengubah status menu menjadi Hidden agar tidak tampil di POS.
     */
    private function ubahStatusHidden(string $id): void
    {
        Menu::cariById($id)->setStatus('Hidden');
    }
}
