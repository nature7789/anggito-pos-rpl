{{--
    DashboardKasirView (class diagram SRS 4.5.2.1)
    - tampilkanDashboardKasir(): halaman ini, dibuka lewat route kasir.dashboard
    Sambutan + tautan cepat ke halaman Transaksi Penjualan (POS).
--}}
@extends('layouts.app')

@section('judul', 'Dashboard Kasir')

@section('konten')
    <div class="space-y-6">
        <x-card>
            <h2 class="text-xl font-semibold text-ink">Selamat datang, {{ auth()->user()->nama }}</h2>
            <x-badge varian="info" class="mt-3">Kasir</x-badge>
        </x-card>

        @if (Route::has('transaksi.index'))
            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                <a href="{{ route('transaksi.index') }}"
                    class="group rounded-card focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary/30">
                    <x-card class="flex items-center gap-4 transition group-hover:bg-primary-soft/40">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
                            <i data-lucide="shopping-cart" class="size-6"></i>
                        </span>
                        <span class="text-base font-semibold text-ink">Transaksi Penjualan</span>
                    </x-card>
                </a>
            </div>
        @endif
    </div>
@endsection
