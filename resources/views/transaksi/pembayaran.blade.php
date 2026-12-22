{{--
    PembayaranView (class diagram SRS 4.5.2.2), modal di halaman POS.
    Atribut (data Alpine di transaksi/index): metodePembayaran, nominalDiterima, kembalian
    - tampilkanFormTunai()            : tombol Tunai → input nominal uang diterima
    - tampilkanKembalian()            : pratinjau "Uang kurang Rp [X]" / "Uang Pas, tidak ada kembalian" / kembalian;
                                        nilai resmi dihitung server (TransaksiController::hitungKembalian)
    - tampilkanPeringatanKembalian()  : "Uang kembalian tidak tersedia" + tombol "Beralih ke QRIS" (tidak disimpan)
    - tampilkanInfoQRIS()             : "Silakan scan QRIS di meja" (setelah prosesQRIS)
    - tampilkanTombolKonfirmasi()     : tombol "Konfirmasi Pembayaran Diterima" (konfirmasiQRIS)
    - tampilkanStruk(transaksi)       : halaman transaksi/struk
    Midtrans Sandbox aktif dan tagihan berjalan (S3-07): bagian QRIS diganti transaksi/qris-midtrans.
    Harus di-include di dalam x-data transaksi/index.
--}}
@php
    $rupiahBayar = fn (int $nilai): string => 'Rp '.number_format($nilai, 0, ',', '.');
@endphp

{{-- Form tanpa isi; tombolnya ada di dalam modal (atribut form="..."), karena form tidak boleh bersarang --}}
@if ($midtransAktif)
    {{-- Midtrans (S3-07): semua tombol QRIS dinonaktifkan setelah diklik, supaya tidak membuat 2 tagihan --}}
    <form id="form-qris" method="POST" action="{{ route('transaksi.qris') }}" class="hidden"
        x-on:submit="document.querySelectorAll('[form=form-qris]').forEach((tombol) => tombol.disabled = true)">@csrf</form>
@else
<form id="form-qris" method="POST" action="{{ route('transaksi.qris') }}" class="hidden">@csrf</form>
@endif
<form id="form-batal-bayar" method="POST" action="{{ route('transaksi.batal') }}" class="hidden">@csrf</form>

<div x-show="bukaBayar" x-cloak
    class="fixed inset-0 z-40 flex items-center justify-center p-4"
    role="dialog" aria-modal="true" aria-labelledby="judul-pembayaran">
    {{-- Overlay ink 40%; menutup modal hanya lewat tombol Batal --}}
    <div class="absolute inset-0 bg-ink/40"></div>

    <div class="relative max-h-[calc(100vh-2rem)] w-full max-w-md overflow-y-auto rounded-[20px] bg-surface p-6 shadow-card">
        <h2 id="judul-pembayaran" class="text-lg font-semibold text-ink">Pembayaran</h2>

        {{-- Ringkasan pesanan --}}
        <div class="mt-4 rounded-xl bg-surface-alt p-4">
            <ul class="space-y-1.5 text-sm">
                @foreach ($keranjang as $item)
                    <li class="flex justify-between gap-3">
                        <span class="min-w-0 text-ink">{{ $item['jumlah'] }} × {{ $item['menu']->nama_menu }}</span>
                        <span class="shrink-0 text-ink tabular-nums">{{ $rupiahBayar($item['subtotal']) }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-3 flex items-baseline justify-between border-t border-line pt-3">
                <span class="text-sm font-medium text-muted">Total</span>
                <span class="text-2xl font-bold text-ink tabular-nums" data-total-bayar>{{ $rupiahBayar($totalHarga) }}</span>
            </div>
        </div>

        {{-- Pilihan metode pembayaran (SRS 6.1 b.4: Tunai atau QRIS) --}}
        <div x-show="metodePembayaran !== 'QRIS'" class="mt-5">
            <p class="mb-1.5 text-[13px] font-medium text-muted">Metode Pembayaran</p>
            <div class="grid grid-cols-2 gap-3">
                <button type="button" x-on:click="tampilkanFormTunai()"
                    x-bind:aria-pressed="metodePembayaran === 'Tunai'"
                    x-bind:class="metodePembayaran === 'Tunai' ? 'border-primary bg-primary-soft text-primary' : 'border-line text-ink hover:border-primary hover:text-primary'"
                    class="flex h-12 items-center justify-center gap-2 rounded-xl border bg-surface text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary/30">
                    <i data-lucide="banknote" class="size-[18px]"></i> Tunai
                </button>
                <button type="submit" form="form-qris"
                    class="flex h-12 items-center justify-center gap-2 rounded-xl border border-line bg-surface text-sm font-semibold text-ink transition hover:border-primary hover:text-primary focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary/30">
                    <i data-lucide="qr-code" class="size-[18px]"></i> QRIS
                </button>
            </div>
        </div>

        {{-- tampilkanFormTunai() --}}
        <form x-show="metodePembayaran === 'Tunai'" method="POST" action="{{ route('transaksi.tunai') }}"
 class="mt-5 space-y-4" novalidate>
            @csrf
            <x-input label="Uang Diterima" name="nominal" type="number" min="0" step="1"
                inputmode="numeric" prefix="Rp" x-model="nominalDiterima" />

            {{-- tampilkanKembalian() --}}
            <div x-show="nominalTerisi" aria-live="polite">
                <p x-show="kembalian < 0" class="text-sm font-medium text-danger"
                    x-text="'Uang kurang ' + rupiah(-kembalian)"></p>
                <p x-show="kembalian === 0" class="text-sm font-semibold text-sage-dark">Uang Pas, tidak ada kembalian</p>
                <div x-show="kembalian > 0" class="flex items-baseline justify-between">
                    <span class="text-sm font-medium text-muted">Kembalian</span>
                    <span class="text-xl font-bold text-ink tabular-nums" x-text="rupiah(kembalian)"></span>
                </div>
            </div>

            {{-- tampilkanPeringatanKembalian(): hanya pemberitahuan, tidak disimpan --}}
            <div x-show="nominalTerisi && kembalian > 0">
                <x-button varian="ghost" class="w-full" x-show="! kembalianTidakTersedia"
                    x-on:click="kembalianTidakTersedia = true">Uang kembalian tidak tersedia</x-button>
                <div x-show="kembalianTidakTersedia" role="alert"
                    class="flex items-start gap-3 rounded-xl border border-warning/30 bg-warning-soft p-4">
                    <i data-lucide="triangle-alert" class="size-5 shrink-0 text-warning"></i>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-ink">Uang kembalian tidak tersedia</p>
                        <p class="mt-0.5 text-[13px] text-muted">Minta uang pas, atau beralih ke QRIS.</p>
                        <x-button type="submit" form="form-qris" varian="outline-primary" ikon="qr-code" class="mt-3">
                            Beralih ke QRIS
                        </x-button>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-button type="submit" form="form-batal-bayar" varian="outline">Batal</x-button>
                <x-button type="submit" ukuran="lg">Proses Pembayaran</x-button>
            </div>
        </form>

        @if ($tagihanQRIS !== null)
        {{-- Midtrans Sandbox (S3-07): QR dinamis + pengecekan status otomatis --}}
        <div x-show="metodePembayaran === 'QRIS'">
            @include('transaksi.qris-midtrans')
        </div>
        @else
        {{-- tampilkanInfoQRIS() dan tampilkanTombolKonfirmasi() --}}
        <div x-show="metodePembayaran === 'QRIS'" class="mt-5">
            <div class="flex flex-col items-center gap-3 rounded-xl border border-line p-6 text-center">
                <span class="flex size-14 items-center justify-center rounded-full bg-primary-soft text-primary">
                    <i data-lucide="qr-code" class="size-7"></i>
                </span>
                <p class="text-base font-semibold text-ink">Silakan scan QRIS di meja</p>
                <p class="text-sm text-muted">Tekan konfirmasi setelah pembayaran masuk.</p>
            </div>

            <form method="POST" action="{{ route('transaksi.qris.konfirmasi') }}"
 class="mt-5 flex justify-end gap-3">
                @csrf
                <x-button type="submit" form="form-batal-bayar" varian="outline">Batal</x-button>
                <x-button type="submit" ukuran="lg">Konfirmasi Pembayaran Diterima</x-button>
            </form>
        </div>
        @endif

        {{-- Belum memilih metode: Batal tetap tersedia --}}
        <div x-show="metodePembayaran === ''" class="mt-5 flex justify-end">
            <x-button type="submit" form="form-batal-bayar" varian="outline">Batal</x-button>
        </div>
    </div>
</div>
