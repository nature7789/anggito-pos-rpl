<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model BahanBaku, sesuai class diagram SRS 4.5.2.4.
 * Stok, stok minimum, dan takaran memakai satuan yang sama (gram, ml, atau pcs);
 * harga_beli adalah harga per satu satuan.
 */
#[Fillable(['nama_bahan', 'satuan', 'stok', 'stok_minimum', 'harga_beli'])]
class BahanBaku extends Model
{
    protected $table = 'bahan_baku';

    protected $primaryKey = 'id_bahan_baku';

    protected function casts(): array
    {
        return [
            'stok' => 'decimal:2',
            'stok_minimum' => 'decimal:2',
            'harga_beli' => 'integer',
        ];
    }

    // Relasi "menggunakan": satu bahan baku dipakai di banyak baris resep
    public function resep(): HasMany
    {
        return $this->hasMany(Resep::class, 'id_bahan_baku', 'id_bahan_baku');
    }

    /**
     * Semua bahan baku, diurutkan menurut nama, untuk daftar bahan baku Admin.
     */
    public static function getAll(): Collection
    {
        return static::orderBy('nama_bahan')->get();
    }

    public function simpan(): bool
    {
        return $this->save();
    }

    public function ubah(): bool
    {
        return $this->save();
    }

    public function hapus(): bool
    {
        return (bool) $this->delete();
    }

    /**
     * True jika stok kurang dari atau sama dengan stok minimum (SRS 4.1 SCP-004 c).
     * Nilai decimal dari database berupa teks ("5.50"), jadi diubah ke angka dulu.
     */
    public function isStokMenipis(): bool
    {
        return (float) $this->stok <= (float) $this->stok_minimum;
    }

    /**
     * True jika stok cukup untuk dipakai sebanyak $jumlah (class diagram 4.5.2.2).
     * Dibandingkan dalam satuan seperseratus (bilangan bulat) agar tidak ada
     * selisih pembulatan float, mis. 8.08 × 3 = 24.240000000000002.
     */
    public function cekStok(int|float|string $jumlah): bool
    {
        return self::keSeperseratus($this->stok) >= self::keSeperseratus($jumlah);
    }

    /**
     * Mengurangi stok sebanyak $jumlah lalu menyimpannya (dipakai setelah transaksi tersimpan).
     */
    public function kurangiStok(int|float|string $jumlah): bool
    {
        $sisa = self::keSeperseratus($this->stok) - self::keSeperseratus($jumlah);
        $this->stok = number_format($sisa / 100, 2, '.', '');

        return $this->save();
    }

    /**
     * 12.5 → 1250. Nilai stok/takaran paling banyak 2 angka di belakang titik.
     */
    public static function keSeperseratus(int|float|string|null $nilai): int
    {
        return (int) round((float) $nilai * 100);
    }
}
