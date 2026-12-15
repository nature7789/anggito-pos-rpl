{{--
    DashboardKasirView (class diagram SRS 4.5.2.1)
    - tampilkanDashboardKasir(): halaman ini, dibuka lewat route kasir.dashboard
    Sprint 1: sambutan. Tautan ke halaman POS ditambahkan di Sprint 2.
--}}
@extends('layouts.app')

@section('judul', 'Dashboard Kasir')

@section('konten')
    <x-card>
        <h2 class="text-xl font-semibold text-ink">Selamat datang, {{ auth()->user()->nama }}</h2>
        <x-badge varian="info" class="mt-3">Kasir</x-badge>
    </x-card>
@endsection
