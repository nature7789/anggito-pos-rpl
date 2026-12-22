<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased">
    @php
        $pengguna = auth()->user();
        // Inisial avatar: huruf pertama dari maksimal dua kata nama
        $inisial = $pengguna
            ? collect(explode(' ', $pengguna->nama))->filter()->take(2)
                ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('')
            : '';
    @endphp

    <div class="flex min-h-screen">
        {{-- SIDEBAR: menu utama di sisi kiri (SRS 5.1.1 a) --}}
        <aside class="sticky top-0 flex h-screen w-20 shrink-0 flex-col border-r border-line bg-surface px-3 py-6 xl:w-62 xl:px-4">
            <div class="flex items-center justify-center gap-3 xl:justify-start xl:px-2">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary text-white">
                    <i data-lucide="coffee" class="size-5"></i>
                </span>
                <span class="hidden text-lg font-bold text-ink xl:inline">Spera POS</span>
            </div>

            {{-- Menu tampil sesuai role; item hanya muncul jika route-nya sudah terdaftar --}}
            <nav class="mt-8 flex flex-1 flex-col gap-1" aria-label="Menu utama">
                @if ($pengguna?->role === 'admin')
                    @if (Route::has('admin.dashboard'))
                        <x-sidebar-link :href="route('admin.dashboard')" ikon="layout-dashboard"
                            :aktif="request()->routeIs('admin.dashboard')">Dashboard</x-sidebar-link>
                    @endif
                    @if (Route::has('transaksi.index'))
                        <x-sidebar-link :href="route('transaksi.index')" ikon="shopping-cart"
                            :aktif="request()->routeIs('transaksi.*')">Transaksi Penjualan</x-sidebar-link>
                    @endif
                    @if (Route::has('menu.index'))
                        <x-sidebar-link :href="route('menu.index')" ikon="coffee"
                            :aktif="request()->routeIs('menu.*')">Kelola Data Menu</x-sidebar-link>
                    @endif
                    @if (Route::has('bahan-baku.index'))
                        <x-sidebar-link :href="route('bahan-baku.index')" ikon="package"
                            :aktif="request()->routeIs('bahan-baku.*', 'resep.*')">Kelola Data Bahan Baku &amp; Resep</x-sidebar-link>
                    @endif
                    @if (Route::has('tutup-kasir.index'))
                        <x-sidebar-link :href="route('tutup-kasir.index')" ikon="wallet"
                            :aktif="request()->routeIs('tutup-kasir.*')">Tutup Kasir</x-sidebar-link>
                    @endif
                    @if (Route::has('pengeluaran.create'))
                        <x-sidebar-link :href="route('pengeluaran.create')" ikon="receipt"
                            :aktif="request()->routeIs('pengeluaran.*')">Pengeluaran Operasional</x-sidebar-link>
                    @endif
                    @if (Route::has('laporan.laba-rugi'))
                        <x-sidebar-link :href="route('laporan.laba-rugi')" ikon="file-text"
                            :aktif="request()->routeIs('laporan.*')">Laporan Laba Rugi</x-sidebar-link>
                    @endif
                @elseif ($pengguna?->role === 'kasir')
                    @if (Route::has('kasir.dashboard'))
                        <x-sidebar-link :href="route('kasir.dashboard')" ikon="layout-dashboard"
                            :aktif="request()->routeIs('kasir.dashboard')">Dashboard</x-sidebar-link>
                    @endif
                    @if (Route::has('transaksi.index'))
                        <x-sidebar-link :href="route('transaksi.index')" ikon="shopping-cart"
                            :aktif="request()->routeIs('transaksi.*')">Transaksi Penjualan</x-sidebar-link>
                    @endif
                @endif
            </nav>

            @if ($pengguna)
                {{-- Chip pengguna + Logout --}}
                <div class="border-t border-line pt-4">
                    <div class="flex items-center justify-center gap-3 xl:justify-start xl:px-2">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-soft text-sm font-semibold text-primary"
                            title="{{ $pengguna->nama }}">{{ $inisial }}</span>
                        <div class="hidden min-w-0 xl:block">
                            <p class="truncate text-sm font-semibold text-ink">{{ $pengguna->nama }}</p>
                            <p class="text-xs text-muted">{{ ucfirst($pengguna->role) }}</p>
                        </div>
                    </div>

                    @if (Route::has('logout'))
                        <form method="POST" action="{{ route('logout') }}" class="mt-4">
                            @csrf
                            <x-button type="submit" varian="outline" ikon="log-out" class="w-full" title="Logout">
                                <span class="hidden xl:inline">Logout</span>
                            </x-button>
                        </form>
                    @endif
                </div>
            @endif
        </aside>

        {{-- AREA KERJA di sisi kanan --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-line bg-surface/80 px-6 backdrop-blur xl:px-8">
                <h1 class="text-2xl font-semibold text-ink">@yield('judul')</h1>
                <p class="text-sm text-muted">{{ now()->translatedFormat('l, d F Y') }}</p>
            </header>

            <main class="flex-1 p-6 xl:p-8">
                @yield('konten')
            </main>
        </div>
    </div>

    <x-toast />
</body>
</html>
