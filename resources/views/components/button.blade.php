{{--
    Tombol standar (DESIGN 4).
    Pemakaian: <x-button>Simpan</x-button>
               <x-button varian="danger" ikon="trash-2" type="submit">Hapus</x-button>
               <x-button varian="outline" href="{{ url('/') }}">Batal</x-button>
               <x-button varian="outline-danger" ukuran="ikon" ikon="trash-2" aria-label="Hapus" />
    varian: primary | outline | danger | ghost | outline-primary | outline-danger
    ukuran: normal | lg | ikon (tombol persegi 40×40 hanya ikon, wajib diberi aria-label)
--}}
@props([
    'varian' => 'primary',
    'ukuran' => 'normal',
    'href' => null,
    'type' => 'button',
    'ikon' => null,
])

@php
    $warna = match ($varian) {
        'outline' => 'border border-line bg-surface text-ink hover:border-primary hover:text-primary',
        'danger' => 'bg-danger text-white hover:bg-danger/90',
        'ghost' => 'text-muted hover:bg-primary-soft hover:text-primary',
        'outline-primary' => 'border border-primary/40 bg-surface text-primary hover:bg-primary-soft',
        'outline-danger' => 'border border-danger/40 bg-surface text-danger hover:bg-danger-soft',
        default => 'bg-primary text-white hover:bg-primary-dark',
    };

    $tinggi = match ($ukuran) {
        'lg' => 'h-12 px-6 text-base',
        'ikon' => 'size-10 shrink-0 text-sm',
        default => 'h-10 px-4 text-sm',
    };

    $kelas = "inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition duration-150 "
        ."focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary/30 "
        ."disabled:cursor-not-allowed disabled:opacity-60 {$tinggi} {$warna}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $kelas]) }}>
        @if ($ikon)<i data-lucide="{{ $ikon }}" class="size-[18px] shrink-0"></i>@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $kelas]) }}>
        @if ($ikon)<i data-lucide="{{ $ikon }}" class="size-[18px] shrink-0"></i>@endif
        {{ $slot }}
    </button>
@endif
