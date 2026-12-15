<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Model Menu, sesuai class diagram SRS 4.5.2.3.
 * getMenuTanpaResep() dibuat di Sprint 2 (membutuhkan data resep).
 */
#[Fillable(['id_kategori', 'nama_menu', 'harga', 'gambar', 'status'])]
class Menu extends Model
{
    protected $table = 'menu';

    protected $primaryKey = 'id_menu';

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
        ];
    }

    // Relasi "mengelompokkan": menu milik satu kategori
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriMenu::class, 'id_kategori', 'id_kategori');
    }

    // Relasi "tercatat dalam": menu tercatat di banyak detail transaksi
    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'id_menu', 'id_menu');
    }

    /**
     * Semua menu (Aktif dan Hidden) beserta kategorinya, untuk daftar menu Admin.
     */
    public static function getAll(): Collection
    {
        return static::with('kategori')->orderBy('nama_menu')->get();
    }

    /**
     * Menu berstatus Aktif saja, untuk halaman POS (Sprint 2).
     */
    public static function getMenuAktif(): Collection
    {
        return static::with('kategori')->where('status', 'Aktif')->orderBy('nama_menu')->get();
    }

    /**
     * Mencari menu berdasarkan id. Id yang tidak ada menghasilkan halaman 404.
     */
    public static function cariById(int|string $id): Menu
    {
        return static::findOrFail($id);
    }

    public function simpan(): bool
    {
        return $this->save();
    }

    public function ubah(): bool
    {
        return $this->save();
    }

    /**
     * Menghapus menu beserta file gambarnya. Baris dihapus lebih dulu, file dihapus
     * setelah itu berhasil, agar gambar tidak hilang jika penghapusan data gagal.
     */
    public function hapus(): bool
    {
        $gambar = $this->gambar;
        $terhapus = (bool) $this->delete();

        if ($terhapus && $gambar) {
            Storage::disk('public')->delete($gambar);
        }

        return $terhapus;
    }

    public function setStatus(string $status): bool
    {
        $this->status = $status;

        return $this->save();
    }
}
