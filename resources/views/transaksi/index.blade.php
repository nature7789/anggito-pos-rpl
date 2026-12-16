{{--
    POSView (class diagram SRS 4.5.2.2), atribut daftarMenu, keranjang, totalHarga
    - tampilkanGridMenu()          : grid kartu menu aktif (gambar, nama, harga)
    - tampilkanLabelHabis(idMenu)  : kartu redup + badge "Habis", tidak bisa diklik
    - inputCatatan(catatan)        : modal Tambah Pesanan (jumlah + catatan opsional)
    - tampilkanKeranjang()         : panel keranjang di kanan + total; satu baris per menu + catatan,
                                     tombol − / + (ubahJumlah) dan Hapus (konfirmasi <x-modal />)
    - tampilkanRingkasan()         : tombol Bayar membuka modal Pembayaran (transaksi/pembayaran)
    - tampilkanPesan(pesan)        : toast pojok kanan atas (komponen x-toast di layout)
--}}
@extends('layouts.app')

@section('judul', 'Transaksi Penjualan')

@section('konten')
    @php
        $rupiah = fn (int $nilai): string => 'Rp '.number_format($nilai, 0, ',', '.');

        // Data menu untuk modal Tambah Pesanan
        $dataMenu = fn ($menu): array => [
            'id' => $menu->id_menu,
            'nama' => $menu->nama_menu,
            'harga' => $rupiah($menu->harga),
            'action' => route('transaksi.keranjang.tambah', $menu->id_menu),
        ];

        // Jika validasi modal gagal, modal dibuka lagi dengan isian lama
        $adaError = $errors->hasAny(['jumlah', 'catatan']);
        $menuLama = $adaError ? $daftarMenu->firstWhere('id_menu', (int) old('id_menu')) : null;

        // Modal Pembayaran dibuka lagi jika nominal tunai ditolak, atau jika QRIS menunggu konfirmasi
        $errorNominal = $errors->has('nominal') && $keranjang->isNotEmpty();
        $metodeAwal = $menungguQRIS ? 'QRIS' : ($errorNominal ? 'Tunai' : '');
    @endphp

    {{-- x-data: wilayah Alpine untuk kartu menu, tombol Hapus, modal Tambah Pesanan, dan modal Pembayaran --}}
    <div x-data="{
            bukaTambah: @js($menuLama !== null),
            menu: @js($menuLama ? $dataMenu($menuLama) : null),
            inputJumlah: @js(old('jumlah', 1)),
            inputCatatan: @js(old('catatan', '')),
            tampilkanTambah(menu) {
                this.menu = menu;
                this.inputJumlah = 1;
                this.inputCatatan = '';
                this.bukaTambah = true;
            },
            tutupTambah() {
                this.bukaTambah = false;
            },

            // Atribut PembayaranView (class diagram 4.5.2.2)
            bukaBayar: @js($metodeAwal !== ''),
            metodePembayaran: @js($metodeAwal),
            nominalDiterima: @js($errorNominal ? (string) old('nominal', '') : ''),
            totalHarga: @js($totalHarga),
            kembalianTidakTersedia: false,
            // Pratinjau saja; nilai resmi dihitung server (hitungKembalian)
            get kembalian() {
                return Number(this.nominalDiterima) - this.totalHarga;
            },
            get nominalTerisi() {
                return String(this.nominalDiterima).trim() !== '';
            },
            rupiah(nilai) {
                return 'Rp ' + Number(nilai).toLocaleString('id-ID');
            },
            tampilkanRingkasan() {
                this.metodePembayaran = '';
                this.nominalDiterima = '';
                this.kembalianTidakTersedia = false;
                this.bukaBayar = true;
            },
            tampilkanFormTunai() {
                this.metodePembayaran = 'Tunai';
                this.kembalianTidakTersedia = false;
            },
        }" class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">

        {{-- tampilkanGridMenu() --}}
        <section aria-label="Daftar menu">
            @if ($daftarMenu->isEmpty())
                <x-card class="flex flex-col items-center justify-center gap-3 py-16 text-center">
                    <span class="flex size-14 items-center justify-center rounded-full bg-surface-alt text-muted">
                        <i data-lucide="coffee" class="size-7"></i>
                    </span>
                    <p class="text-base font-semibold text-ink">Belum ada menu aktif</p>
                </x-card>
            @else
                <div class="grid grid-cols-2 gap-4 md:grid-cols-3 2xl:grid-cols-4">
                    @foreach ($daftarMenu as $menu)
                        @php
                            $habis = in_array($menu->id_menu, $menuHabis, true);
                        @endphp
                        <button type="button"
                            @disabled($habis)
                            aria-label="{{ $habis ? $menu->nama_menu.' habis' : 'Tambah '.$menu->nama_menu }}"
                            data-menu="{{ json_encode($dataMenu($menu)) }}"
                            x-on:click="tampilkanTambah(JSON.parse($el.dataset.menu))"
                            @class([
                                'group relative flex flex-col overflow-hidden rounded-card bg-surface text-left shadow-card transition',
                                'focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary/30',
                                'cursor-not-allowed opacity-50 grayscale' => $habis,
                                'hover:-translate-y-0.5 hover:ring-2 hover:ring-primary/40' => ! $habis,
                            ])>
                            @if ($menu->gambar)
                                <img src="{{ Storage::url($menu->gambar) }}" alt="{{ $menu->nama_menu }}"
                                    class="aspect-[4/3] w-full object-cover">
                            @else
                                <span class="flex aspect-[4/3] w-full items-center justify-center bg-surface-alt text-muted">
                                    <i data-lucide="coffee" class="size-8"></i>
                                </span>
                            @endif

                            {{-- tampilkanLabelHabis(idMenu) --}}
                            @if ($habis)
                                <x-badge varian="habis" class="absolute top-3 left-3">Habis</x-badge>
                            @endif

                            <span class="flex flex-1 flex-col gap-1 p-4">
                                <span class="font-semibold text-ink">{{ $menu->nama_menu }}</span>
                                <span class="text-sm font-semibold text-primary tabular-nums">{{ $rupiah($menu->harga) }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- tampilkanKeranjang() --}}
        <x-card class="sticky top-24 flex flex-col p-0">
            <div class="flex items-center gap-2 border-b border-line px-5 py-4">
                <i data-lucide="shopping-cart" class="size-5 text-primary"></i>
                <h2 class="text-base font-semibold text-ink">Keranjang</h2>
            </div>

            @if ($keranjang->isEmpty())
                <p class="px-5 py-10 text-center text-sm text-muted">Keranjang masih kosong</p>
            @else
                <ul class="max-h-[55vh] divide-y divide-line overflow-y-auto">
                    @foreach ($keranjang as $item)
                        @php
                            $namaMenu = $item['menu']->nama_menu;
                            $urlUbah = route('transaksi.keranjang.ubah', $item['kunci']);
                            $urlHapus = route('transaksi.keranjang.hapus', $item['kunci']);
                            $pesanHapus = "Hapus {$namaMenu} dari keranjang?";
                        @endphp
                        <li class="px-5 py-3" data-kunci="{{ $item['kunci'] }}">
                            <div class="flex items-start gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="font-medium text-ink">{{ $namaMenu }}</p>
                                    @if ($item['catatan'])
                                        <p class="mt-0.5 text-[13px] text-muted italic">Catatan: {{ $item['catatan'] }}</p>
                                    @endif
                                </div>
                                <span class="text-sm font-semibold text-ink tabular-nums">{{ $rupiah($item['subtotal']) }}</span>
                            </div>

                            <div class="mt-2 flex items-center gap-2">
                                {{-- − : jumlah > 1 dikurangi langsung; jumlah 1 membuka konfirmasi hapus --}}
                                @if ($item['jumlah'] > 1)
                                    <form method="POST" action="{{ $urlUbah }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="aksi" value="kurang">
                                        <x-button type="submit" varian="outline" ukuran="ikon" ikon="minus"
                                            title="Kurangi" aria-label="Kurangi jumlah {{ $namaMenu }}" />
                                    </form>
                                @else
                                    <x-button varian="outline" ukuran="ikon" ikon="minus"
                                        title="Kurangi" aria-label="Kurangi jumlah {{ $namaMenu }}"
                                        data-action="{{ $urlHapus }}" data-pesan="{{ $pesanHapus }}"
                                        x-on:click="$dispatch('buka-modal-hapus', { action: $el.dataset.action, pesan: $el.dataset.pesan })" />
                                @endif

                                <span class="w-8 text-center font-semibold text-ink tabular-nums" data-jumlah>{{ $item['jumlah'] }}</span>

                                <form method="POST" action="{{ $urlUbah }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="aksi" value="tambah">
                                    <x-button type="submit" varian="outline" ukuran="ikon" ikon="plus"
                                        title="Tambah" aria-label="Tambah jumlah {{ $namaMenu }}" />
                                </form>

                                <span class="flex-1 text-[13px] text-muted tabular-nums">× {{ $rupiah($item['menu']->harga) }}</span>

                                <x-button varian="outline-danger" ukuran="ikon" ikon="trash-2"
                                    title="Hapus" aria-label="Hapus {{ $namaMenu }} dari keranjang"
                                    data-action="{{ $urlHapus }}" data-pesan="{{ $pesanHapus }}"
                                    x-on:click="$dispatch('buka-modal-hapus', { action: $el.dataset.action, pesan: $el.dataset.pesan })" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="space-y-4 border-t border-line px-5 py-4">
                <div class="flex items-baseline justify-between">
                    <span class="text-sm font-medium text-muted">Total</span>
                    <span class="text-2xl font-bold text-ink tabular-nums" data-total>{{ $rupiah($totalHarga) }}</span>
                </div>
                {{-- tampilkanRingkasan(): keranjang kosong → tombol nonaktif (SRS 6.2 b.2, dicek ulang di server) --}}
                <x-button ukuran="lg" class="w-full" :disabled="$keranjang->isEmpty()"
                    x-on:click="tampilkanRingkasan()">Bayar</x-button>
            </div>
        </x-card>

        @include('transaksi.tambah')

        @if ($keranjang->isNotEmpty())
            @include('transaksi.pembayaran')
        @endif
    </div>

    {{-- Konfirmasi hapus baris keranjang; pesan "Hapus [Nama Menu] dari keranjang?" dikirim tombolnya --}}
    <x-modal judul="Hapus dari Keranjang" pesan="" />
@endsection
