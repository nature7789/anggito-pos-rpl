{{--
    DashboardAdminView (class diagram SRS 4.5.2.1) = DashboardView (class diagram 4.5.2.5)
    - tampilkanDashboardAdmin(): halaman ini, dibuka lewat route admin.dashboard (LaporanController::dashboard)
    - atribut omzetHariIni, jumlahTransaksi, menuTerlaris
    - tampilkanRingkasan()     : tiga kartu ringkasan hari ini
    - tampilkanPesanKosong()   : angka 0 + "Belum ada data transaksi untuk periode ini"
--}}
@extends('layouts.app')

@section('judul', 'Dashboard Admin')

@section('konten')
    @php
        $rupiah = fn (int $nilai): string => 'Rp '.number_format($nilai, 0, ',', '.');
    @endphp

    <div class="space-y-6">
        <x-card>
            <h2 class="text-xl font-semibold text-ink">Selamat datang, {{ auth()->user()->nama }}</h2>
            <x-badge varian="info" class="mt-3">Admin/Pemilik</x-badge>
        </x-card>

        {{-- tampilkanRingkasan() --}}
        <section aria-labelledby="judul-ringkasan" class="space-y-4">
            <h2 id="judul-ringkasan" class="text-lg font-semibold text-ink">
                Ringkasan Hari Ini <span class="text-sm font-normal text-muted">({{ today()->format('d/m/Y') }})</span>
            </h2>

            @if ($jumlahTransaksi === 0)
                {{-- tampilkanPesanKosong() --}}
                <div role="status" class="flex items-start gap-3 rounded-xl border border-line bg-surface-alt p-4">
                    <i data-lucide="file-text" class="size-5 shrink-0 text-muted"></i>
                    <p class="text-sm text-ink">Belum ada data transaksi untuk periode ini</p>
                </div>
            @endif

            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                <x-card class="flex items-center gap-4">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
                        <i data-lucide="banknote" class="size-6"></i>
                    </span>
                    <div>
                        <p class="text-[13px] font-medium text-muted">Omzet Hari Ini</p>
                        <p class="text-2xl font-bold text-ink tabular-nums" data-ringkasan="omzet">{{ $rupiah($omzetHariIni) }}</p>
                    </div>
                </x-card>

                <x-card class="flex items-center gap-4">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
                        <i data-lucide="shopping-cart" class="size-6"></i>
                    </span>
                    <div>
                        <p class="text-[13px] font-medium text-muted">Jumlah Transaksi</p>
                        <p class="text-2xl font-bold text-ink tabular-nums" data-ringkasan="jumlah-transaksi">{{ number_format($jumlahTransaksi, 0, ',', '.') }}</p>
                    </div>
                </x-card>

                <x-card class="md:col-span-2 xl:col-span-1">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
                            <i data-lucide="coffee" class="size-5"></i>
                        </span>
                        <p class="text-[13px] font-medium text-muted">Menu Terlaris</p>
                    </div>

                    @if ($menuTerlaris->isEmpty())
                        {{-- Pesan kosong sudah tampil di atas kartu --}}
                        <p class="mt-4 text-2xl font-bold text-muted" data-ringkasan="menu-terlaris-kosong" aria-label="Belum ada menu terjual">-</p>
                    @else
                        <ol class="mt-4 space-y-2" data-ringkasan="menu-terlaris">
                            @foreach ($menuTerlaris as $urutan => $menu)
                                <li class="flex items-center justify-between gap-3 text-sm">
                                    <span class="min-w-0 truncate text-ink">
                                        <span class="font-semibold text-muted">{{ $urutan + 1 }}.</span> {{ $menu->nama_menu }}
                                    </span>
                                    <span class="shrink-0 font-semibold text-ink tabular-nums">{{ (int) $menu->jumlah_terjual }} porsi</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </x-card>
            </div>
        </section>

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
