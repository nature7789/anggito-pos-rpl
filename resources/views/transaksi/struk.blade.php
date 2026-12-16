{{--
    PembayaranView::tampilkanStruk(transaksi) (class diagram SRS 4.5.2.2, sequence 4.6.2 langkah 35).
    Struk digital di layar, tanpa tombol cetak (SRS 2.5 e). Dibuka lewat TransaksiController::struk(id).
    Uang diterima dan kembalian hanya tampil untuk struk Tunai terakhir ($dataTunai dari session),
    karena keduanya tidak disimpan di database.
--}}
@extends('layouts.app')

@section('judul', 'Struk Transaksi')

@section('konten')
    @php
        $rupiah = fn (int $nilai): string => 'Rp '.number_format($nilai, 0, ',', '.');
    @endphp

    <div class="mx-auto max-w-md">
        <x-card class="p-0">
            <div class="border-b border-dashed border-line px-6 py-5 text-center">
                <p class="text-lg font-bold text-ink">Spera Coffee</p>
                <p class="text-sm text-muted">Tambak Boyo, Condong Catur</p>
            </div>

            <dl class="grid grid-cols-2 gap-y-1 border-b border-dashed border-line px-6 py-4 text-sm">
                <dt class="text-muted">No. Transaksi</dt>
                <dd class="text-right font-semibold text-ink tabular-nums" data-nomor>#{{ $transaksi->id_transaksi }}</dd>
                <dt class="text-muted">Tanggal</dt>
                <dd class="text-right text-ink tabular-nums">{{ $transaksi->tanggal->format('d/m/Y H:i') }}</dd>
                <dt class="text-muted">Kasir</dt>
                <dd class="text-right text-ink">{{ $transaksi->user->nama }}</dd>
            </dl>

            <ul class="divide-y divide-line px-6">
                @foreach ($detail as $item)
                    <li class="py-3">
                        <div class="flex justify-between gap-3">
                            <span class="font-medium text-ink">{{ $item->menu->nama_menu }}</span>
                            <span class="shrink-0 font-semibold text-ink tabular-nums">{{ $rupiah($item->subtotal) }}</span>
                        </div>
                        <p class="text-[13px] text-muted tabular-nums">{{ $item->jumlah }} × {{ $rupiah($item->harga) }}</p>
                        @if ($item->catatan)
                            <p class="text-[13px] text-muted italic">Catatan: {{ $item->catatan }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>

            <dl class="space-y-2 border-t border-dashed border-line px-6 py-4">
                <div class="flex items-baseline justify-between">
                    <dt class="text-sm font-medium text-muted">Total</dt>
                    <dd class="text-2xl font-bold text-ink tabular-nums" data-total>{{ $rupiah($transaksi->total) }}</dd>
                </div>
                <div class="flex justify-between text-sm">
                    <dt class="text-muted">Metode Pembayaran</dt>
                    <dd class="font-semibold text-ink" data-metode>{{ $transaksi->metode_pembayaran }}</dd>
                </div>
                @if ($dataTunai)
                    <div class="flex justify-between text-sm">
                        <dt class="text-muted">Uang Diterima</dt>
                        <dd class="text-ink tabular-nums" data-nominal>{{ $rupiah($dataTunai['nominal_diterima']) }}</dd>
                    </div>
                    <div class="flex justify-between text-sm">
                        <dt class="text-muted">Kembalian</dt>
                        <dd class="font-semibold text-ink tabular-nums" data-kembalian>{{ $rupiah($dataTunai['kembalian']) }}</dd>
                    </div>
                @endif
            </dl>
        </x-card>

        <x-button :href="route('transaksi.index')" ukuran="lg" ikon="plus" class="mt-6 w-full">Transaksi Baru</x-button>
    </div>
@endsection
