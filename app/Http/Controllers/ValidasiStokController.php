<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\Resep;
use App\Models\Transaksi;

/**
 * Validasi Stok Bahan Baku (use case «include» dari Mengelola Transaksi Penjualan),
 * sesuai class diagram SRS 4.5.2.2. Tidak punya route: dipanggil oleh TransaksiController.
 *
 * Semua jumlah bahan dihitung dalam satuan seperseratus (bilangan bulat),
 * mis. 8.08 gram → 808, agar tidak ada selisih pembulatan float.
 */
class ValidasiStokController extends Controller
{
    /**
     * Nama bahan pertama yang stoknya kurang pada validasi terakhir.
     * Null jika validasi lolos atau jika menu belum memiliki resep.
     */
    private ?string $bahanKurang = null;

    /**
     * Resep per menu yang sudah diambil pada request ini, agar tidak di-query berulang.
     *
     * @var array<int, \Illuminate\Database\Eloquent\Collection>
     */
    private array $resepMenu = [];

    /**
     * True jika menu bisa dibuat sebanyak $qty, dengan memperhitungkan bahan yang sudah
     * dipakai menu lain di keranjang. $qty = jumlah total menu ini (semua baris catatannya)
     * yang akan ada di keranjang.
     * Menu tanpa resep selalu dianggap tidak tersedia ("Habis").
     */
    public function validasiStok(int|string $idMenu, int $qty): bool
    {
        $this->bahanKurang = null;
        $kebutuhan = $this->hitungKebutuhanBahan($idMenu, $qty);

        if ($kebutuhan === []) {
            return false;
        }

        // Jumlah menu lain di keranjang, dijumlahkan per menu (satu menu bisa punya beberapa baris catatan)
        $jumlahMenuLain = [];
        foreach (TransaksiController::ambilKeranjang() as $baris) {
            if ((int) $baris['id_menu'] !== (int) $idMenu) {
                $jumlahMenuLain[$baris['id_menu']] = ($jumlahMenuLain[$baris['id_menu']] ?? 0) + $baris['jumlah'];
            }
        }

        // Tambahkan kebutuhan menu lain yang memakai bahan yang sama
        foreach ($jumlahMenuLain as $idMenuLain => $jumlahMenu) {
            foreach ($this->hitungKebutuhanBahan($idMenuLain, $jumlahMenu) as $idBahan => $jumlah) {
                if (isset($kebutuhan[$idBahan])) {
                    $kebutuhan[$idBahan] += $jumlah;
                }
            }
        }

        foreach ($kebutuhan as $idBahan => $jumlah) {
            if (! $this->cekKetersediaan($idBahan, $jumlah)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Mengurangi stok bahan baku sesuai seluruh detail transaksi yang sudah tersimpan.
     * Dipanggil di dalam DB transaction yang sama dengan penyimpanan transaksi.
     */
    public function kurangiStok(int|string $idTransaksi): void
    {
        foreach (Transaksi::cariById($idTransaksi)->getDetail() as $detail) {
            foreach ($this->hitungKebutuhanBahan($detail->id_menu, $detail->jumlah) as $idBahan => $jumlah) {
                BahanBaku::findOrFail($idBahan)->kurangiStok(number_format($jumlah / 100, 2, '.', ''));
            }
        }
    }

    /**
     * Nama bahan yang kurang pada validasi terakhir (untuk pesan "Stok [Nama Bahan] tidak mencukupi").
     */
    public function getBahanKurang(): ?string
    {
        return $this->bahanKurang;
    }

    /**
     * Kebutuhan bahan untuk $qty porsi menu: [id_bahan_baku => jumlah_bahan × qty] dalam seperseratus.
     * Array kosong berarti menu belum memiliki resep.
     *
     * @return array<int, int>
     */
    private function hitungKebutuhanBahan(int|string $idMenu, int $qty): array
    {
        $this->resepMenu[(int) $idMenu] ??= Resep::getByMenu($idMenu);

        $kebutuhan = [];
        foreach ($this->resepMenu[(int) $idMenu] as $resep) {
            $kebutuhan[$resep->id_bahan_baku] = BahanBaku::keSeperseratus($resep->jumlah_bahan) * $qty;
        }

        return $kebutuhan;
    }

    /**
     * True jika stok bahan cukup untuk kebutuhan (dalam seperseratus).
     * Stok dibaca langsung dari database agar selalu terbaru.
     */
    private function cekKetersediaan(int|string $idBahan, int $kebutuhan): bool
    {
        $bahan = BahanBaku::find($idBahan);

        if ($bahan && $bahan->cekStok(number_format($kebutuhan / 100, 2, '.', ''))) {
            return true;
        }

        $this->bahanKurang = $bahan?->nama_bahan;

        return false;
    }
}
