{{--
    Layar QR Midtrans Sandbox (S3-07, permintaan dosen di luar SRS), bagian PembayaranView.
    Di-include transaksi/pembayaran hanya jika ada tagihan Midtrans yang berjalan.
    - tampilkanQRMidtrans()       : gambar QR dari Midtrans + total tagihan + "Berlaku sampai HH:mm WIB"
    - tampilkanStatusPembayaran() : status hasil pengecekan berkala (komponen Alpine qrisMidtrans di app.js)
    - salinTautanQR()             : salin tautan gambar QR untuk QRIS Simulator Midtrans
    Saat lunas, form konfirmasi dikirim otomatis (konfirmasiQRIS); server mengecek ulang ke Midtrans.
--}}
@php
    $statusAwal = $tagihanQRIS['gagal_simpan'] !== null ? 'gagal_simpan' : 'menunggu';
@endphp

<div x-data="qrisMidtrans(@js([
        'urlStatus' => route('transaksi.qris.status'),
        'urlQr' => $tagihanQRIS['url_qr'],
        'status' => $statusAwal,
        'pesan' => $tagihanQRIS['gagal_simpan'] ?? '',
    ]))" data-qris-midtrans class="mt-5 space-y-4">

    {{-- tampilkanQRMidtrans() --}}
    <div class="flex flex-col items-center gap-3 rounded-xl border border-line p-5 text-center">
        <img x-bind:src="urlQr" x-show="! gambarGagal" x-on:error="gambarGagal = true"
            alt="Kode QR pembayaran QRIS" width="224" height="224"
            class="size-56 rounded-lg bg-surface object-contain">
        <div x-show="gambarGagal" x-cloak role="alert"
            class="flex size-56 flex-col items-center justify-center gap-2 rounded-lg bg-surface-alt p-4 text-muted">
            <i data-lucide="qr-code" class="size-8"></i>
            <p class="text-sm font-medium text-ink">Gambar QR gagal dimuat</p>
            <p class="text-[13px]">Salin tautan QR untuk dibuka di QRIS Simulator.</p>
        </div>

        <div>
            <p class="text-sm font-medium text-muted">Total Tagihan</p>
            <p class="text-2xl font-bold text-ink tabular-nums" data-total-qris>Rp {{ number_format($tagihanQRIS['total'], 0, ',', '.') }}</p>
        </div>
        <p class="text-sm text-muted">Berlaku sampai {{ $tagihanQRIS['berlaku_sampai'] }} WIB</p>
    </div>

    {{-- tampilkanStatusPembayaran() --}}
    <div aria-live="polite" class="rounded-xl bg-surface-alt px-4 py-3 text-sm" data-status-qris>
        <p x-show="status === 'menunggu'" class="flex items-center gap-2 font-medium text-ink">
            <span class="size-2 shrink-0 animate-pulse rounded-full bg-primary"></span> Menunggu pembayaran…
        </p>
        <p x-show="status === 'lunas'" x-cloak class="font-semibold text-sage-dark">Pembayaran diterima, menyimpan transaksi…</p>
        <p x-show="['galat', 'gagal_simpan', 'tidak_sesuai', 'kedaluwarsa', 'batal', 'tidak_ditemukan'].includes(status)" x-cloak
            x-bind:class="status === 'galat' ? 'text-muted' : 'font-medium text-danger'" x-text="pesan"></p>
    </div>

    {{-- Tautan untuk disalin manual jika clipboard ditolak browser --}}
    <div x-show="salinGagal" x-cloak>
        <label for="tautan-qr" class="mb-1.5 block text-[13px] font-medium text-muted">Salin tautan QR secara manual</label>
        <input id="tautan-qr" type="text" readonly x-ref="tautanManual" x-bind:value="urlQr"
            x-on:focus="$el.select()"
            class="h-10 w-full rounded-xl border border-line bg-surface px-3 text-sm text-ink focus:border-primary focus:outline-none focus:ring-3 focus:ring-primary/30">
    </div>

    {{-- "Coba Simpan Lagi" = konfirmasiQRIS (juga dikirim otomatis saat lunas) --}}
    <form method="POST" action="{{ route('transaksi.qris.konfirmasi') }}" x-ref="formKonfirmasi"
        class="flex flex-wrap justify-end gap-3 pt-1">
        @csrf
        <x-button varian="outline" ikon="copy" class="mr-auto" x-on:click="salinTautan()">Salin Tautan QR</x-button>
        <x-button type="submit" form="form-batal-bayar" varian="outline">Batal</x-button>
        <x-button type="submit" ukuran="lg" x-show="status === 'gagal_simpan'" x-cloak>Coba Simpan Lagi</x-button>
    </form>

    {{-- Toast "Tautan QR disalin" (gaya sama dengan x-toast sukses; dipicu di browser) --}}
    <div x-show="tampilDisalin" x-cloak x-transition.opacity.duration.200ms role="status" data-toast="sukses"
        class="fixed top-4 right-4 z-50 flex w-[360px] max-w-[calc(100vw-2rem)] items-start gap-3 rounded-xl border border-sage bg-sage-soft p-4 shadow-card">
        <i data-lucide="circle-check" class="size-5 shrink-0 text-sage-dark"></i>
        <p class="flex-1 text-sm text-ink">Tautan QR disalin</p>
        <button type="button" x-on:click="tampilDisalin = false" aria-label="Tutup notifikasi"
            class="shrink-0 rounded-md text-muted transition hover:text-ink focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary/30">
            <i data-lucide="x" class="size-4"></i>
        </button>
    </div>
</div>
