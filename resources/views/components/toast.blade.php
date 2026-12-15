{{--
    Toast notifikasi pojok kanan atas (SRS 5.1.1 d, DESIGN 4).
    Sudah dipasang di layouts/app dan layouts/guest; tidak perlu dipanggil di halaman.
    Dipicu dari controller:  return redirect()->route(...)->with('success', 'Menu berhasil ditambahkan');
    Kunci session: success (sukses) | error (error) | warning (peringatan).
    Error validasi pertama otomatis tampil sebagai toast error.
--}}
@php
    $daftarToast = [];

    if (session('success')) {
        $daftarToast[] = ['varian' => 'sukses', 'pesan' => session('success')];
    }

    if (session('error')) {
        $daftarToast[] = ['varian' => 'error', 'pesan' => session('error')];
    } elseif (isset($errors) && $errors->any()) {
        $daftarToast[] = ['varian' => 'error', 'pesan' => $errors->first()];
    }

    if (session('warning')) {
        $daftarToast[] = ['varian' => 'peringatan', 'pesan' => session('warning')];
    }

    $gaya = [
        'sukses' => ['kotak' => 'border-sage bg-sage-soft', 'ikon' => 'circle-check', 'warnaIkon' => 'text-sage-dark'],
        'error' => ['kotak' => 'border-danger/30 bg-danger-soft', 'ikon' => 'circle-x', 'warnaIkon' => 'text-danger'],
        'peringatan' => ['kotak' => 'border-warning/30 bg-warning-soft', 'ikon' => 'triangle-alert', 'warnaIkon' => 'text-warning'],
    ];
@endphp

<div class="pointer-events-none fixed top-4 right-4 z-50 flex w-[360px] max-w-[calc(100vw-2rem)] flex-col gap-3" aria-live="polite">
    @foreach ($daftarToast as $toast)
        @php($g = $gaya[$toast['varian']])
        <div x-data="{ tampil: true }" x-init="setTimeout(() => tampil = false, 4000)" x-show="tampil"
            x-transition.opacity.duration.200ms
            role="{{ $toast['varian'] === 'error' ? 'alert' : 'status' }}"
            data-toast="{{ $toast['varian'] }}"
            class="pointer-events-auto flex items-start gap-3 rounded-xl border p-4 shadow-card {{ $g['kotak'] }}">
            <i data-lucide="{{ $g['ikon'] }}" class="size-5 shrink-0 {{ $g['warnaIkon'] }}"></i>
            <p class="flex-1 text-sm text-ink">{{ $toast['pesan'] }}</p>
            <button type="button" x-on:click="tampil = false" aria-label="Tutup notifikasi"
                class="shrink-0 rounded-md text-muted transition hover:text-ink focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary/30">
                <i data-lucide="x" class="size-4"></i>
            </button>
        </div>
    @endforeach
</div>
