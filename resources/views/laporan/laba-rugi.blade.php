{{--
    LaporanLabaRugiView (class diagram SRS 4.5.2.5), atribut periode
    - pilihPeriode()        : tombol Harian / Mingguan / Bulanan + tanggal acuan (maks hari ini)
    - tampilkanLaporan()    : Omzet, HPP, Biaya Operasional, Laba Bersih + rincian pengeluaran
                              (LaporanController::labaRugi → hitungOmzet → hitungHPP →
                              hitungBiayaOperasional → hitungLabaBersih)
    - tombolEksporPDF()     : tombol "Ekspor PDF" → LaporanController::eksporPDF (unduh file PDF)
--}}
@extends('layouts.app')

@section('judul', 'Laporan Laba Rugi')

@section('konten')
    @php
        // Minus memakai tanda "−" (U+2212) di layar
        $rupiah = fn (int $nilai): string => ($nilai < 0 ? '−' : '').'Rp '.number_format(abs($nilai), 0, ',', '.');
        $tanggalIni = $tanggalAcuan->toDateString();
        $labelPeriode = $awal->equalTo($akhir)
            ? $awal->format('d/m/Y')
            : $awal->format('d/m/Y').' – '.$akhir->format('d/m/Y');
    @endphp

    <div class="mx-auto max-w-[880px] space-y-6">
        {{-- pilihPeriode() --}}
        <x-card>
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="mb-1.5 text-[13px] font-medium text-muted">Periode</p>
                    <div class="inline-flex rounded-xl border border-line bg-surface-alt p-1" role="group" aria-label="Pilih periode">
                        @foreach (\App\Http\Controllers\LaporanController::PERIODE as $kunci => $label)
                            <a href="{{ route('laporan.laba-rugi', ['periode' => $kunci, 'tanggal' => $tanggalIni]) }}"
                                @if ($kunci === $jenisPeriode) aria-current="page" @endif
                                @class([
                                    'rounded-lg px-4 py-2 text-sm font-semibold transition',
                                    'focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary/30',
                                    'bg-primary text-white' => $kunci === $jenisPeriode,
                                    'text-muted hover:text-primary' => $kunci !== $jenisPeriode,
                                ])>{{ $label }}</a>
                        @endforeach
                    </div>
                </div>

                <form method="GET" action="{{ route('laporan.laba-rugi', $jenisPeriode) }}" class="flex items-end gap-3" novalidate>
                    <x-input label="Tanggal" name="tanggal" type="date" :value="$tanggalIni"
                        max="{{ today()->toDateString() }}" />
                    <x-button type="submit" varian="outline">Tampilkan</x-button>
                </form>
            </div>
        </x-card>

        {{-- tampilkanLaporan() --}}
        <x-card>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-ink">Laporan Laba Rugi {{ \App\Http\Controllers\LaporanController::PERIODE[$jenisPeriode] }}</h2>
                    <p class="mt-0.5 text-sm text-muted" data-laporan="periode">{{ $labelPeriode }}</p>
                </div>

                {{-- tombolEksporPDF(): periode dan tanggal acuan sama dengan laporan di layar --}}
                <x-button varian="primary" ikon="file-down" data-laporan="ekspor-pdf"
                    href="{{ route('laporan.ekspor-pdf', ['periode' => $jenisPeriode, 'tanggal' => $tanggalIni]) }}">Ekspor PDF</x-button>
            </div>

            @if (! $adaTransaksi)
                <div role="status" class="mt-5 flex items-start gap-3 rounded-xl border border-line bg-surface-alt p-4">
                    <i data-lucide="file-text" class="size-5 shrink-0 text-muted"></i>
                    <p class="text-sm text-ink">Belum ada data transaksi untuk periode ini</p>
                </div>
            @endif

            @if ($menuTanpaResep->isNotEmpty())
                <div role="alert" class="mt-5 flex items-start gap-3 rounded-xl border border-warning/30 bg-warning-soft p-4">
                    <i data-lucide="triangle-alert" class="size-5 shrink-0 text-warning"></i>
                    <p class="text-sm text-ink" data-laporan="menu-tanpa-resep">HPP {{ $menuTanpaResep->implode(', ') }} dihitung 0 karena belum memiliki resep</p>
                </div>
            @endif

            <dl class="mt-5 divide-y divide-line text-sm">
                <div class="flex items-center justify-between py-3">
                    <dt class="text-muted">Omzet</dt>
                    <dd class="font-semibold text-ink tabular-nums" data-laporan="omzet">{{ $rupiah($omzet) }}</dd>
                </div>
                <div class="flex items-center justify-between py-3">
                    <dt class="text-muted">HPP</dt>
                    <dd class="font-semibold text-ink tabular-nums" data-laporan="hpp">{{ $rupiah($hpp) }}</dd>
                </div>
                <div class="flex items-center justify-between py-3">
                    <dt class="text-muted">Biaya Operasional</dt>
                    <dd class="font-semibold text-ink tabular-nums" data-laporan="biaya-operasional">{{ $rupiah($biayaOperasional) }}</dd>
                </div>
                <div class="flex items-center justify-between py-4">
                    <dt class="text-base font-semibold text-ink">Laba Bersih</dt>
                    <dd @class([
                        'text-2xl font-bold tabular-nums',
                        'text-danger' => $labaBersih < 0,
                        'text-ink' => $labaBersih >= 0,
                    ]) data-laporan="laba-bersih">{{ $rupiah($labaBersih) }}</dd>
                </div>
            </dl>

            <p class="mt-2 text-[13px] text-muted">Laba Bersih = Omzet − HPP − Biaya Operasional.
                HPP dihitung dari resep dan harga beli saat ini.</p>
        </x-card>

        {{-- Rincian Biaya Operasional (PengeluaranOperasional::getByPeriode) --}}
        <x-card class="p-0">
            <h2 class="px-6 pt-6 text-lg font-semibold text-ink">Rincian Biaya Operasional</h2>

            @if ($daftarPengeluaran->isEmpty())
                <p class="px-6 pt-3 pb-6 text-sm text-muted">Tidak ada pengeluaran operasional pada periode ini</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-surface-alt text-left text-[13px] font-medium text-muted">
                            <tr>
                                <th scope="col" class="px-6 py-3">Tanggal</th>
                                <th scope="col" class="px-6 py-3">Kategori</th>
                                <th scope="col" class="px-6 py-3">Keterangan</th>
                                <th scope="col" class="px-6 py-3 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($daftarPengeluaran as $pengeluaran)
                                <tr class="hover:bg-primary-soft/40">
                                    <td class="px-6 py-3 whitespace-nowrap text-ink">{{ $pengeluaran->tanggal->format('d/m/Y') }}</td>
                                    <td class="px-6 py-3 text-ink">{{ $pengeluaran->kategori }}</td>
                                    <td class="px-6 py-3 text-muted">{{ $pengeluaran->keterangan ?? '-' }}</td>
                                    <td class="px-6 py-3 text-right font-semibold text-ink tabular-nums">{{ $rupiah($pengeluaran->jumlah) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
@endsection
