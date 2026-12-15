{{--
    Badge status (DESIGN 4). Selalu berisi teks, bukan hanya warna.
    Pemakaian: <x-badge varian="aktif">Aktif</x-badge>   <x-badge varian="hidden">Hidden</x-badge>
    varian: aktif | hidden | habis | menipis | info
--}}
@props(['varian' => 'info'])

@php
    $warna = match ($varian) {
        'aktif' => 'bg-sage text-sage-dark',
        'hidden' => 'bg-hidden/20 text-ink',
        'habis' => 'bg-danger-soft text-danger',
        'menipis' => 'bg-warning-soft text-warning',
        default => 'bg-primary-soft text-primary',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium {$warna}"]) }}>
    {{ $slot }}
</span>
