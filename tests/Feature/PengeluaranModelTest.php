<?php

namespace Tests\Feature;

use App\Models\PengeluaranOperasional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Pengujian model PengeluaranOperasional (class diagram SRS 4.5.2.5).
 */
class PengeluaranModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_tabel_dan_primary_key_sesuai_erd(): void
    {
        $model = new PengeluaranOperasional();

        $this->assertSame('pengeluaran_operasional', $model->getTable());
        $this->assertSame('id_pengeluaran', $model->getKeyName());
        $this->assertTrue(Schema::hasColumns('pengeluaran_operasional', ['id_pengeluaran', 'id_user', 'kategori', 'tanggal', 'jumlah', 'keterangan']));
    }

    public function test_kategori_sesuai_srs(): void
    {
        $this->assertSame(['Es Batu', 'Listrik', 'Gas', 'Kemasan', 'Lain-lain'], PengeluaranOperasional::KATEGORI);
    }

    public function test_simpan_dan_relasi_user(): void
    {
        $admin = User::factory()->admin()->create();

        $pengeluaran = new PengeluaranOperasional([
            'id_user' => $admin->id_user,
            'kategori' => 'Listrik',
            'tanggal' => '2026-12-22',
            'jumlah' => 250000,
            'keterangan' => null,
        ]);

        $this->assertTrue($pengeluaran->simpan());
        $this->assertSame($admin->id_user, $pengeluaran->fresh()->user->id_user);
        $this->assertCount(1, $admin->pengeluaranOperasional);
        $this->assertSame(250000, $pengeluaran->fresh()->jumlah);
    }
}
