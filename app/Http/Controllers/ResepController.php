<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\Resep;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * Mengelola Data Resep / Mapping Resep (SCP-004), sesuai class diagram SRS 4.5.2.4.
 * Satu form resep per menu berisi beberapa baris bahan baku. Parameter {id} pada
 * update dan destroy adalah id_menu, karena satu resep = seluruh baris milik satu menu.
 */
class ResepController extends Controller
{
    /**
     * Hasil validasi terakhir dari validasiInputResep(): menyimpan pesan error dan data valid.
     */
    private ?Validator $validator = null;

    /**
     * Halaman Mapping Resep (MappingResepView): menu tanpa resep dan resep tersimpan.
     */
    public function index(): View
    {
        return view('resep.index', [
            'daftarMenuTanpaResep' => Menu::getMenuTanpaResep(),
            'daftarMenuResep' => Menu::with(['kategori', 'resep.bahanBaku'])
                ->has('resep')
                ->orderBy('nama_menu')
                ->get(),
        ]);
    }

    /**
     * Form resep satu menu: kosong jika menu belum memiliki resep, terisi jika sudah (mode ubah).
     */
    public function create(string $idMenu): View
    {
        $menu = Menu::cariById($idMenu);

        return view('resep.form', [
            'menu' => $menu->load('kategori'),
            'daftarResep' => Resep::getByMenu($menu->id_menu),
            'daftarBahan' => BahanBaku::getAll(),
        ]);
    }

    /**
     * Menyimpan resep baru untuk menu yang belum memiliki resep.
     */
    public function store(Request $request): RedirectResponse
    {
        $menu = Menu::cariById((int) $request->input('id_menu'));

        // Menu sudah punya resep (mis. form dikirim dari dua tab): perlakukan sebagai ubah
        if ($menu->resep()->exists()) {
            return $this->update($request, (string) $menu->id_menu);
        }

        if (! $this->validasiInputResep($request)) {
            return back()->withErrors($this->validator)->withInput();
        }

        $daftarBaris = $this->validator->validated()['resep'];

        DB::transaction(function () use ($menu, $daftarBaris) {
            foreach ($daftarBaris as $baris) {
                $resep = new Resep([
                    'id_menu' => $menu->id_menu,
                    'id_bahan_baku' => $baris['id_bahan_baku'],
                    'jumlah_bahan' => $baris['jumlah_bahan'],
                ]);
                $resep->simpan();
            }
        });

        return redirect()->route('resep.index')->with('success', 'Resep berhasil disimpan');
    }

    /**
     * Menyimpan perubahan resep satu menu ($id = id_menu): baris lama diubah takarannya,
     * bahan baru ditambahkan, dan bahan yang tidak ada lagi di form dihapus.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $menu = Menu::cariById($id);

        if (! $this->validasiInputResep($request)) {
            return back()->withErrors($this->validator)->withInput();
        }

        $daftarBaris = $this->validator->validated()['resep'];

        DB::transaction(function () use ($menu, $daftarBaris) {
            $resepLama = Resep::getByMenu($menu->id_menu)->keyBy('id_bahan_baku');

            foreach ($daftarBaris as $baris) {
                $resep = $resepLama->pull($baris['id_bahan_baku']);

                if ($resep) {
                    $resep->jumlah_bahan = $baris['jumlah_bahan'];
                    $resep->ubah();
                } else {
                    $resep = new Resep([
                        'id_menu' => $menu->id_menu,
                        'id_bahan_baku' => $baris['id_bahan_baku'],
                        'jumlah_bahan' => $baris['jumlah_bahan'],
                    ]);
                    $resep->simpan();
                }
            }

            // Sisa baris lama = bahan yang dihapus dari form
            foreach ($resepLama as $resep) {
                $resep->hapus();
            }
        });

        return redirect()->route('resep.index')->with('success', 'Resep berhasil diupdate');
    }

    /**
     * Menghapus seluruh resep satu menu ($id = id_menu). Menu kembali ke daftar tanpa resep.
     */
    public function destroy(string $id): RedirectResponse
    {
        $menu = Menu::cariById($id);
        $daftarResep = Resep::getByMenu($menu->id_menu);

        abort_if($daftarResep->isEmpty(), 404);

        DB::transaction(function () use ($daftarResep) {
            foreach ($daftarResep as $resep) {
                $resep->hapus();
            }
        });

        return redirect()->route('resep.index')->with('success', 'Resep berhasil dihapus');
    }

    /**
     * Memeriksa baris-baris resep dari form. Mengembalikan true jika semua valid.
     * Pesan error dan data valid disimpan di $this->validator untuk dipakai store/update.
     */
    private function validasiInputResep(Request $request): bool
    {
        $pesanBahan = 'Bahan baku tidak ditemukan';
        $pesanTakaran = 'Takaran harus berupa angka positif';

        $this->validator = ValidatorFacade::make($request->all(), [
            'resep' => ['required', 'array', 'min:1'],
            'resep.*.id_bahan_baku' => ['required', 'integer', 'exists:bahan_baku,id_bahan_baku', 'distinct'],
            'resep.*.jumlah_bahan' => [
                'required',
                function (string $attribute, mixed $value, Closure $fail) use ($pesanTakaran) {
                    if (! $this->validasiTakaran($value)) {
                        $fail($pesanTakaran);
                    }
                },
            ],
        ], [
            'resep.required' => 'Resep minimal berisi satu bahan baku',
            'resep.array' => 'Resep minimal berisi satu bahan baku',
            'resep.min' => 'Resep minimal berisi satu bahan baku',
            'resep.*.id_bahan_baku.required' => $pesanBahan,
            'resep.*.id_bahan_baku.integer' => $pesanBahan,
            'resep.*.id_bahan_baku.exists' => $pesanBahan,
            'resep.*.id_bahan_baku.distinct' => 'Bahan baku sudah ada di resep menu ini',
            'resep.*.jumlah_bahan.required' => $pesanTakaran,
        ]);

        return $this->validator->passes();
    }

    /**
     * True jika takaran berupa angka lebih dari 0, maksimal 2 angka di belakang titik,
     * dan muat di kolom jumlah_bahan decimal(10,2).
     */
    private function validasiTakaran(mixed $takaran): bool
    {
        if (! is_string($takaran) && ! is_int($takaran) && ! is_float($takaran)) {
            return false;
        }

        if (! preg_match('/^\d+(\.\d{1,2})?$/', (string) $takaran)) {
            return false;
        }

        $nilai = (float) $takaran;

        return $nilai > 0 && $nilai <= 99999999.99;
    }
}
