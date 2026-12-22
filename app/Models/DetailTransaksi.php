<?php

namespace App\Models;

use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Model DetailTransaksi, sesuai class diagram SRS 4.5.2.2 dan 4.5.2.3.
 */
#[Fillable(['id_transaksi', 'id_menu', 'jumlah', 'harga', 'subtotal', 'catatan'])]
class DetailTransaksi extends Model
{
    protected $table = 'detail_transaksi';

    protected $primaryKey = 'id_detail';

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    // Relasi "memiliki": detail milik satu transaksi
    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    // Relasi "tercatat dalam": detail transaksi merujuk ke satu menu
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }

    /**
     * Mengisi subtotal (harga × jumlah) lalu menyimpan baris detail.
     */
    public function simpan(): bool
    {
        $this->subtotal = $this->hitungSubtotal();

        return $this->save();
    }

    /**
     * Subtotal = harga satuan saat transaksi × jumlah (SRS 6.1 b.6).
     */
    public function hitungSubtotal(): int
    {
        return (int) $this->harga * (int) $this->jumlah;
    }

    /**
     * True jika menu pernah tercatat di transaksi (dipakai sebelum menu dihapus).
     */
    public static function cekMenuDipakai(int|string $idMenu): bool
    {
        return static::where('id_menu', $idMenu)->exists();
    }

    /**
     * HPP periode = Σ jumlah terjual × takaran resep × harga_beli bahan (catatan sequence 4.6.5).
     * Memakai resep dan harga beli saat ini (detail_transaksi tidak menyimpan HPP).
     * Dihitung dalam seperseratus rupiah (bilangan bulat, takaran 2 desimal), lalu dibulatkan
     * SEKALI ke rupiah terdekat (,50 ke atas). Menu tanpa resep menyumbang 0.
     */
    public static function hitungHPP(CarbonPeriod $periode): int
    {
        // id_menu => total porsi terjual dalam periode
        $jumlahPerMenu = static::terjualDalamPeriode($periode)
            ->groupBy('detail_transaksi.id_menu')
            ->selectRaw('detail_transaksi.id_menu, SUM(detail_transaksi.jumlah) as total_jumlah')
            ->pluck('total_jumlah', 'id_menu');

        $totalSeperseratus = 0;

        Resep::with('bahanBaku')->whereIn('id_menu', $jumlahPerMenu->keys())->get()
            ->each(function (Resep $resep) use ($jumlahPerMenu, &$totalSeperseratus) {
                $totalSeperseratus += (int) $jumlahPerMenu[$resep->id_menu]
                    * BahanBaku::keSeperseratus($resep->jumlah_bahan)
                    * $resep->bahanBaku->harga_beli;
            });

        return intdiv($totalSeperseratus + 50, 100);
    }

    /**
     * 5 menu dengan porsi terjual terbanyak dalam periode (SCP-005 d).
     * Jumlah sama → urut nama menu A–Z. Menu Hidden yang terjual tetap dihitung.
     * Setiap baris berisi id_menu, nama_menu, jumlah_terjual.
     */
    public static function getMenuTerlaris(CarbonPeriod $periode): Collection
    {
        return static::terjualDalamPeriode($periode)
            ->join('menu', 'menu.id_menu', '=', 'detail_transaksi.id_menu')
            ->groupBy('detail_transaksi.id_menu', 'menu.nama_menu')
            ->select('detail_transaksi.id_menu', 'menu.nama_menu')
            ->selectRaw('SUM(detail_transaksi.jumlah) as jumlah_terjual')
            ->orderByDesc('jumlah_terjual')
            ->orderBy('menu.nama_menu')
            ->limit(5)
            ->get();
    }

    /**
     * Nama menu yang terjual dalam periode tetapi tidak punya resep (HPP-nya dihitung 0),
     * urut abjad. Dipakai untuk peringatan di laporan laba rugi.
     */
    public static function getMenuTerjualTanpaResep(CarbonPeriod $periode): SupportCollection
    {
        return static::terjualDalamPeriode($periode)
            ->join('menu', 'menu.id_menu', '=', 'detail_transaksi.id_menu')
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('resep')
                ->whereColumn('resep.id_menu', 'detail_transaksi.id_menu'))
            ->distinct()
            ->orderBy('menu.nama_menu')
            ->pluck('menu.nama_menu');
    }

    /**
     * Detail transaksi yang transaksinya terjadi dalam periode (tanggal awal s.d. akhir).
     */
    private static function terjualDalamPeriode(CarbonPeriod $periode): Builder
    {
        return static::query()
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi')
            ->whereDate('transaksi.tanggal', '>=', $periode->getStartDate()->toDateString())
            ->whereDate('transaksi.tanggal', '<=', $periode->getEndDate()->toDateString());
    }
}
