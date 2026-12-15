{{--
    MappingResepView (class diagram SRS 4.5.2.4)
    - tampilkanMenuTanpaResep() : kartu "Menu Belum Memiliki Resep" (menu Aktif dan Hidden)
    - tampilkanFormResep()      : tombol Buat Resep / Ubah membuka resep/form.blade.php
    - konfirmasi hapus resep    : tombol Hapus membuka <x-modal />
    Pesan sukses/error tampil lewat toast (komponen x-toast di layout).
--}}
@extends('layouts.app')

@section('judul', 'Mapping Resep')

@section('konten')
    @php
        // 18.00 → "18", 8.08 → "8,08"
        $formatAngka = function ($nilai): string {
            $teks = number_format((float) $nilai, 2, ',', '.');

            return rtrim(rtrim($teks, '0'), ',');
        };
    @endphp

    {{-- x-data: wilayah Alpine, agar x-on:click tombol Hapus dipasang --}}
    <div x-data class="space-y-6">
        <div class="flex justify-end">
            <x-button varian="outline" :href="route('bahan-baku.index')" ikon="package">Kembali ke Bahan Baku</x-button>
        </div>

        {{-- tampilkanMenuTanpaResep() --}}
        <x-card class="overflow-hidden p-0">
            <div class="border-b border-line px-6 py-4">
                <h2 class="text-base font-semibold text-ink">Menu Belum Memiliki Resep</h2>
            </div>

            @if ($daftarMenuTanpaResep->isEmpty())
                <p class="px-6 py-10 text-center text-sm text-muted">Semua menu sudah memiliki resep</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($daftarMenuTanpaResep as $menu)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-3">
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="font-medium text-ink">{{ $menu->nama_menu }}</span>
                                <span class="text-sm text-muted">{{ $menu->kategori->nama_kategori }}</span>
                                <x-badge :varian="$menu->status === 'Aktif' ? 'aktif' : 'hidden'">{{ $menu->status }}</x-badge>
                            </div>
                            <x-button varian="outline-primary" ikon="plus" :href="route('resep.create', $menu->id_menu)"
                                aria-label="Buat Resep {{ $menu->nama_menu }}">Buat Resep</x-button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        {{-- Resep tersimpan --}}
        <x-card class="overflow-hidden p-0">
            <div class="border-b border-line px-6 py-4">
                <h2 class="text-base font-semibold text-ink">Resep Tersimpan</h2>
            </div>

            @if ($daftarMenuResep->isEmpty())
                <div class="flex flex-col items-center justify-center gap-3 px-6 py-16 text-center">
                    <span class="flex size-14 items-center justify-center rounded-full bg-surface-alt text-muted">
                        <i data-lucide="book-open" class="size-7"></i>
                    </span>
                    <p class="text-base font-semibold text-ink">Belum ada resep</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface-alt text-[13px] text-muted">
                            <tr>
                                <th scope="col" class="px-6 py-3 font-medium">Menu</th>
                                <th scope="col" class="px-6 py-3 font-medium">Bahan Baku &amp; Takaran</th>
                                <th scope="col" class="px-6 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($daftarMenuResep as $menu)
                                <tr class="align-top transition hover:bg-primary-soft/40">
                                    <td class="px-6 py-3">
                                        <p class="font-medium text-ink">{{ $menu->nama_menu }}</p>
                                        <div class="mt-1 flex items-center gap-2">
                                            <span class="text-[13px] text-muted">{{ $menu->kategori->nama_kategori }}</span>
                                            <x-badge :varian="$menu->status === 'Aktif' ? 'aktif' : 'hidden'">{{ $menu->status }}</x-badge>
                                        </div>
                                    </td>
                                    <td class="px-6 py-3">
                                        <ul class="space-y-1">
                                            @foreach ($menu->resep->sortBy('id_resep') as $resep)
                                                <li class="text-ink">
                                                    {{ $resep->bahanBaku->nama_bahan }}
                                                    <span class="text-muted tabular-nums">
                                                        {{ $formatAngka($resep->jumlah_bahan) }} {{ $resep->bahanBaku->satuan }}
                                                    </span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td class="px-6 py-3">
                                        <div class="flex justify-end gap-2">
                                            <x-button varian="outline-primary" ukuran="ikon" ikon="pencil"
                                                :href="route('resep.create', $menu->id_menu)"
                                                title="Ubah" aria-label="Ubah resep {{ $menu->nama_menu }}" />
                                            <x-button varian="outline-danger" ukuran="ikon" ikon="trash-2"
                                                title="Hapus" aria-label="Hapus resep {{ $menu->nama_menu }}"
                                                data-action="{{ route('resep.destroy', $menu->id_menu) }}"
                                                x-on:click="$dispatch('buka-modal-hapus', { action: $el.dataset.action })" />
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>

    <x-modal judul="Hapus Resep" pesan="Yakin ingin menghapus resep menu ini?" />
@endsection
