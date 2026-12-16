<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\DetailTransaksi;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pengujian method model Transaksi, DetailTransaksi, dan BahanBaku::cekStok()/kurangiStok()
 * (class diagram SRS 4.5.2.2).
 */
class TransaksiModelTest extends TestCase
{
    use RefreshDatabase;

    private function buatBahan(float|string $stok): BahanBaku
    {
        return BahanBaku::create(['nama_bahan' => 'Susu UHT', 'satuan' => 'ml', 'stok' => $stok, 'stok_minimum' => 0, 'harga_beli' => 19]);
    }

    public static function kasusCekStok(): array
    {
        return [
            'kurang dari stok' => ['24.24', '24.23', true],
            'sama dengan stok' => ['24.24', '24.24', true],
            'lebih dari stok' => ['24.24', '24.25', false],
            'hasil kali float' => ['24.24', 8.08 * 3, true],
            'stok nol' => ['0', '0.01', false],
        ];
    }

    #[DataProvider('kasusCekStok')]
    public function test_cek_stok(string $stok, float|string $jumlah, bool $hasil): void
    {
        $this->assertSame($hasil, $this->buatBahan($stok)->cekStok($jumlah));
    }

    public function test_kurangi_stok_tepat_dua_desimal(): void
    {
        $bahan = $this->buatBahan('24.24');

        $this->assertTrue($bahan->kurangiStok(8.08));
        $this->assertTrue($bahan->kurangiStok('8.08'));
        $this->assertTrue($bahan->kurangiStok(8.08));

        $this->assertSame('0.00', $bahan->fresh()->stok);
    }

    public function test_detail_transaksi_simpan_mengisi_subtotal(): void
    {
        [$transaksi, $menu] = $this->buatTransaksi();

        $detail = new DetailTransaksi(['id_transaksi' => $transaksi->id_transaksi, 'id_menu' => $menu->id_menu, 'jumlah' => 3, 'harga' => 18000]);

        $this->assertSame(54000, $detail->hitungSubtotal());
        $this->assertTrue($detail->simpan());
        $this->assertDatabaseHas('detail_transaksi', ['id_detail' => $detail->id_detail, 'subtotal' => 54000]);
    }

    public function test_transaksi_cari_by_id_dan_get_detail(): void
    {
        [$transaksi, $menu, $user] = $this->buatTransaksi();
        DetailTransaksi::create(['id_transaksi' => $transaksi->id_transaksi, 'id_menu' => $menu->id_menu, 'jumlah' => 1, 'harga' => 18000, 'subtotal' => 18000, 'catatan' => 'kurang gula']);
        DetailTransaksi::create(['id_transaksi' => $transaksi->id_transaksi, 'id_menu' => $menu->id_menu, 'jumlah' => 2, 'harga' => 18000, 'subtotal' => 36000]);

        $hasil = Transaksi::cariById($transaksi->id_transaksi);
        $detail = $hasil->getDetail();

        $this->assertSame('Tunai', $hasil->metode_pembayaran);
        $this->assertSame($user->id_user, $hasil->user->id_user);
        $this->assertSame([1, 2], $detail->pluck('jumlah')->all());
        $this->assertTrue($detail->first()->relationLoaded('menu'));
        $this->assertSame(1, $user->transaksi()->count());
    }

    public function test_transaksi_cari_by_id_tidak_ada_404(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        Transaksi::cariById(999);
    }

    /**
     * @return array{0: Transaksi, 1: Menu, 2: User}
     */
    private function buatTransaksi(): array
    {
        $user = User::factory()->kasir()->create();
        $kategori = KategoriMenu::firstOrCreate(['nama_kategori' => 'Kopi']);
        $menu = Menu::create(['id_kategori' => $kategori->id_kategori, 'nama_menu' => 'Aren Latte', 'harga' => 18000, 'gambar' => null, 'status' => 'Aktif']);

        $transaksi = new Transaksi(['id_user' => $user->id_user, 'tanggal' => now(), 'total' => 54000, 'metode_pembayaran' => 'Tunai']);
        $transaksi->simpan();

        return [$transaksi, $menu, $user];
    }
}
