{{--
    Item menu sidebar (DESIGN 3.1). Dipakai di layouts/app.
    Pemakaian: <x-sidebar-link :href="route('menu.index')" ikon="coffee" :aktif="request()->routeIs('menu.*')">Kelola Data Menu</x-sidebar-link>
--}}
@props(['href', 'ikon', 'aktif' => false])

<a href="{{ $href }}" title="{{ trim($slot) }}" @if ($aktif) aria-current="page" @endif
    @class([
        'relative flex h-11 items-center justify-center gap-3 rounded-xl px-3 text-sm font-medium transition xl:justify-start',
        'focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary/30',
        // Aktif: latar primary-soft, teks primary, garis kiri 3px primary
        'bg-primary-soft text-primary before:absolute before:inset-y-2 before:left-0 before:w-[3px] before:rounded-r before:bg-primary' => $aktif,
        'text-muted hover:bg-primary-soft/60 hover:text-ink' => ! $aktif,
    ])>
    <i data-lucide="{{ $ikon }}" class="size-5 shrink-0"></i>
    <span class="hidden xl:inline">{{ $slot }}</span>
</a>
