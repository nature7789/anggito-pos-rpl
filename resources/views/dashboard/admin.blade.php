{{--
    DashboardAdminView (class diagram SRS 4.5.2.1)
    - tampilkanDashboardAdmin(): halaman ini, dibuka lewat route admin.dashboard
    Sprint 1: sambutan + tautan cepat. Ringkasan omzet dibuat di Sprint 3.
--}}
@extends('layouts.app')

@section('judul', 'Dashboard Admin')

@section('konten')
    <div class="space-y-6">
        <x-card>
            <h2 class="text-xl font-semibold text-ink">Selamat datang, {{ auth()->user()->nama }}</h2>
            <x-badge varian="info" class="mt-3">Admin/Pemilik</x-badge>
        </x-card>

        @php
            // Tautan cepat: hanya fitur yang route-nya sudah ada
            $tautanCepat = collect([
                ['route' => 'transaksi.index', 'ikon' => 'shopping-cart', 'teks' => 'Transaksi Penjualan'],
                ['route' => 'menu.index', 'ikon' => 'coffee', 'teks' => 'Kelola Data Menu'],
                ['route' => 'bahan-baku.index', 'ikon' => 'package', 'teks' => 'Kelola Data Bahan Baku & Resep'],
            ])->filter(fn ($tautan) => Route::has($tautan['route']));
        @endphp

        @if ($tautanCepat->isNotEmpty())
            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($tautanCepat as $tautan)
                    <a href="{{ route($tautan['route']) }}"
                        class="group rounded-card focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary/30">
                        <x-card class="flex items-center gap-4 transition group-hover:bg-primary-soft/40">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
                                <i data-lucide="{{ $tautan['ikon'] }}" class="size-6"></i>
                            </span>
                            <span class="text-base font-semibold text-ink">{{ $tautan['teks'] }}</span>
                        </x-card>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endsection
