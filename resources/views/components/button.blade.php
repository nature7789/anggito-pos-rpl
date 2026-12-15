{{--
    Tombol standar (DESIGN 4).
    Pemakaian: <x-button>Simpan</x-button>
               <x-button varian="danger" ikon="trash-2" type="submit">Hapus</x-button>
               <x-button varian="outline" href="{{ url('/') }}">Batal</x-button>
    varian: primary | outline | danger | ghost      ukuran: normal | lg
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
        default => 'bg-primary text-white hover:bg-primary-dark',
    };

    $tinggi = $ukuran === 'lg' ? 'h-12 px-6 text-base' : 'h-10 px-4 text-sm';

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
