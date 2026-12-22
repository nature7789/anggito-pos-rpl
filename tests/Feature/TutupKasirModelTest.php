<?php

namespace Tests\Feature;

use App\Models\Transaksi;
use App\Models\TutupKasir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pengujian model TutupKasir dan Transaksi::getTotalTunai() (class diagram SRS 4.5.2.5).
 */
class TutupKasirModelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function transaksi(string $tanggal, int $total, string $metode): void
    {
        Transaksi::create([
            'id_user' => $this->admin->id_user,
            'tanggal' => $tanggal,
            'total' => $total,
            'metode_pembayaran' => $metode,
        ]);
    }

    public function test_get_total_tunai_hanya_menjumlah_tunai_pada_tanggal_itu(): void
    {
        $this->transaksi('2026-12-22 08:00:00', 15000, 'Tunai');
        $this->transaksi('2026-12-22 23:59:59', 19000, 'Tunai');
        $this->transaksi('2026-12-22 10:00:00', 20000, 'QRIS');
        $this->transaksi('2026-12-21 23:59:59', 50000, 'Tunai');
        $this->transaksi('2026-12-23 00:00:00', 70000, 'Tunai');

        $this->assertSame(34000, Transaksi::getTotalTunai('2026-12-22'));
    }

    public function test_get_total_tunai_nol_jika_tidak_ada_transaksi(): void
    {
        $this->transaksi('2026-12-22 10:00:00', 20000, 'QRIS');

        $this->assertSame(0, Transaksi::getTotalTunai('2026-12-22'));
    }

    public function test_simpan_dan_get_by_tanggal(): void
    {
        $tutup = new TutupKasir([
            'id_user' => $this->admin->id_user,
            'tanggal' => '2026-12-22',
            'total_kas' => 100000,
            'uang_fisik' => 95000,
            'selisih' => -5000,
            'keterangan' => null,
        ]);

        $this->assertTrue($tutup->simpan());

        $hasil = TutupKasir::getByTanggal('2026-12-22');
        $this->assertSame($tutup->id_tutup_kasir, $hasil->id_tutup_kasir);
        $this->assertSame(-5000, $hasil->selisih);
        $this->assertSame($this->admin->id_user, $hasil->user->id_user);
        $this->assertCount(1, $this->admin->tutupKasir);
        $this->assertNull(TutupKasir::getByTanggal('2026-12-21'));
    }

    /**
     * Batas anomali: |selisih| × 10 > total_kas (keputusan C3).
     */
    public static function dataAnomali(): array
    {
        return [
            'pas' => [100000, 0, false],
            'kurang tepat 10%' => [100000, -10000, false],
            'lebih tepat 10%' => [100000, 10000, false],
            'kurang lebih dari 10%' => [100000, -10001, true],
            'lebih lebih dari 10%' => [100000, 10001, true],
            'total 0 selisih 0' => [0, 0, false],
            'total 0 ada uang' => [0, 1, true],
        ];
    }

    #[DataProvider('dataAnomali')]
    public function test_is_anomali(int $totalKas, int $selisih, bool $harapan): void
    {
        $tutup = new TutupKasir(['total_kas' => $totalKas, 'selisih' => $selisih]);

        $this->assertSame($harapan, $tutup->isAnomali());
    }
}
