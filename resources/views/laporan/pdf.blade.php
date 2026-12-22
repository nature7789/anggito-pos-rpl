{{--
    PDF Laporan Laba Rugi (SCP-005 f), dibuat LaporanController::eksporPDF dengan data yang sama
    dengan halaman laporan (dataLaporan). Dirender dompdf dengan font bawaan Helvetica:
    - tanpa file font tambahan dan tanpa folder storage/fonts;
    - teks tetap memakai karakter ASCII saja (minus "-" biasa, bukan "−"), karena Helvetica
      bawaan PDF tidak punya karakter seperti "−" (U+2212).
--}}
@php
    $rupiah = fn (int $nilai): string => ($nilai < 0 ? '-' : '').'Rp '.number_format(abs($nilai), 0, ',', '.');
    $labelPeriode = $awal->equalTo($akhir)
        ? $awal->format('d/m/Y')
        : $awal->format('d/m/Y').' - '.$akhir->format('d/m/Y');
    $namaPeriode = \App\Http\Controllers\LaporanController::PERIODE[$jenisPeriode];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Laba Rugi {{ $namaPeriode }} {{ $labelPeriode }}</title>
    <style>
        @page { margin: 32px 40px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 12px; color: #23223F; }
        .toko { text-align: center; border-bottom: 1px dashed #DDDFC8; padding-bottom: 10px; }
        .toko h1 { font-size: 18px; margin: 0; }
        .toko p { margin: 2px 0 0; color: #6B6A85; }
        h2 { font-size: 15px; margin: 18px 0 2px; }
        h3 { font-size: 13px; margin: 22px 0 6px; }
        .muted { color: #6B6A85; }
        .kotak { margin-top: 12px; padding: 8px 10px; border: 1px solid #DDDFC8; background: #F6F7EC; }
        .peringatan { border-color: #C98A12; background: #FCF1D6; }
        table { width: 100%; border-collapse: collapse; }
        .ringkasan { margin-top: 12px; }
        .ringkasan td { padding: 7px 0; border-bottom: 1px solid #DDDFC8; }
        .ringkasan .laba td { font-size: 14px; font-weight: bold; border-bottom: none; padding-top: 10px; }
        .kanan { text-align: right; }
        .minus { color: #D64545; }
        .rincian th { background: #F6F7EC; color: #6B6A85; font-weight: bold; text-align: left; padding: 6px; }
        .rincian td { padding: 6px; border-bottom: 1px solid #DDDFC8; vertical-align: top; }
        .catatan { margin-top: 14px; font-size: 10px; color: #6B6A85; }
    </style>
</head>
<body>
    <div class="toko">
        <h1>Spera Coffee</h1>
        <p>Tambak Boyo, Condong Catur</p>
    </div>

    <h2>Laporan Laba Rugi {{ $namaPeriode }}</h2>
    <p class="muted" style="margin: 0;">Periode: {{ $namaPeriode }} ({{ $labelPeriode }})</p>

    @if (! $adaTransaksi)
        <div class="kotak">Belum ada data transaksi untuk periode ini</div>
    @endif

    @if ($menuTanpaResep->isNotEmpty())
        <div class="kotak peringatan">HPP {{ $menuTanpaResep->implode(', ') }} dihitung 0 karena belum memiliki resep</div>
    @endif

    <table class="ringkasan">
        <tr>
            <td>Omzet</td>
            <td class="kanan">{{ $rupiah($omzet) }}</td>
        </tr>
        <tr>
            <td>HPP</td>
            <td class="kanan">{{ $rupiah($hpp) }}</td>
        </tr>
        <tr>
            <td>Biaya Operasional</td>
            <td class="kanan">{{ $rupiah($biayaOperasional) }}</td>
        </tr>
        <tr class="laba">
            <td>Laba Bersih</td>
            <td class="kanan {{ $labaBersih < 0 ? 'minus' : '' }}">{{ $rupiah($labaBersih) }}</td>
        </tr>
    </table>

    <h3>Rincian Biaya Operasional</h3>
    @if ($daftarPengeluaran->isEmpty())
        <p class="muted">Tidak ada pengeluaran operasional pada periode ini</p>
    @else
        <table class="rincian">
            <thead>
                <tr>
                    <th style="width: 18%;">Tanggal</th>
                    <th style="width: 18%;">Kategori</th>
                    <th>Keterangan</th>
                    <th class="kanan" style="width: 20%;">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($daftarPengeluaran as $pengeluaran)
                    <tr>
                        <td>{{ $pengeluaran->tanggal->format('d/m/Y') }}</td>
                        <td>{{ $pengeluaran->kategori }}</td>
                        <td>{{ $pengeluaran->keterangan ?? '-' }}</td>
                        <td class="kanan">{{ $rupiah($pengeluaran->jumlah) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <p class="catatan">
        Laba Bersih = Omzet - HPP - Biaya Operasional. HPP dihitung dari resep dan harga beli saat ini.<br>
        Dicetak: {{ $waktuCetak->format('d/m/Y H:i') }} WIB
    </p>
</body>
</html>
