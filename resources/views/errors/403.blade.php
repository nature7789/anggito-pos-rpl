{{-- Dipakai otomatis oleh Laravel saat abort(403), mis. Kasir membuka halaman Admin --}}
@extends('layouts.guest')

@section('judul', 'Akses Ditolak')

@section('konten')
    @php
        $pengguna = auth()->user();
        $namaRute = match ($pengguna?->role) {
            'admin' => 'admin.dashboard',
            'kasir' => 'kasir.dashboard',
            default => null,
        };
        $tautanKembali = $namaRute && Route::has($namaRute) ? route($namaRute) : url('/');
    @endphp

    <div class="flex min-h-screen items-center justify-center p-6">
        <x-card class="w-full max-w-md text-center">
            <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-danger-soft">
                <i data-lucide="triangle-alert" class="size-7 text-danger"></i>
            </span>
            <p class="mt-4 text-sm font-semibold text-danger">403</p>
            <h1 class="mt-1 text-2xl font-semibold text-ink">Akses Ditolak</h1>
            <p class="mt-2 text-sm text-muted">Anda tidak memiliki hak akses ke halaman ini.</p>
            <x-button :href="$tautanKembali" class="mt-6">Kembali ke Dashboard</x-button>
        </x-card>
    </div>
@endsection
