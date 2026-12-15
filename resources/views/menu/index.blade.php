{{--
    DaftarMenuView (class diagram SRS 4.5.2.3), atribut daftarMenu
    - tampilkanDaftarMenu()     : tabel di bawah
    - tampilkanKonfirmasiHapus(): tombol Hapus membuka <x-modal /> ("Yakin ingin menghapus menu ini?")
    - tampilkanNotifikasi(pesan): toast pojok kanan atas (komponen x-toast di layout)
--}}
@extends('layouts.app')

@section('judul', 'Kelola Data Menu')

@section('konten')
    {{-- x-data: wilayah Alpine, agar x-on:click tombol Hapus dipasang --}}
    <div x-data class="space-y-6">
        <div class="flex justify-end">
            <x-button :href="route('menu.create')" ikon="plus">Tambah Menu</x-button>
        </div>

        <x-card class="overflow-hidden p-0">
            @if ($daftarMenu->isEmpty())
                <div class="flex flex-col items-center justify-center gap-3 px-6 py-16 text-center">
                    <span class="flex size-14 items-center justify-center rounded-full bg-surface-alt text-muted">
                        <i data-lucide="coffee" class="size-7"></i>
                    </span>
                    <p class="text-base font-semibold text-ink">Belum ada menu</p>
                    <x-button :href="route('menu.create')" ikon="plus">Tambah Menu</x-button>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface-alt text-[13px] text-muted">
                            <tr>
                                <th scope="col" class="px-6 py-3 font-medium">Gambar</th>
                                <th scope="col" class="px-6 py-3 font-medium">Nama Menu</th>
                                <th scope="col" class="px-6 py-3 font-medium">Kategori</th>
                                <th scope="col" class="px-6 py-3 text-right font-medium">Harga</th>
                                <th scope="col" class="px-6 py-3 font-medium">Status</th>
                                <th scope="col" class="px-6 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($daftarMenu as $menu)
                                <tr class="transition hover:bg-primary-soft/40">
                                    <td class="px-6 py-3">
                                        @if ($menu->gambar)
                                            <img src="{{ Storage::url($menu->gambar) }}" alt="{{ $menu->nama_menu }}"
                                                class="size-12 rounded-[10px] object-cover">
                                        @else
                                            <span class="flex size-12 items-center justify-center rounded-[10px] bg-surface-alt text-muted">
                                                <i data-lucide="image" class="size-5"></i>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3 font-medium text-ink">{{ $menu->nama_menu }}</td>
                                    <td class="px-6 py-3 text-muted">{{ $menu->kategori->nama_kategori }}</td>
                                    <td class="px-6 py-3 text-right font-semibold text-ink tabular-nums">
                                        Rp {{ number_format($menu->harga, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-3">
                                        <x-badge :varian="$menu->status === 'Aktif' ? 'aktif' : 'hidden'">{{ $menu->status }}</x-badge>
                                    </td>
                                    <td class="px-6 py-3">
                                        <div class="flex justify-end gap-2">
                                            <x-button varian="outline-primary" ukuran="ikon" ikon="pencil"
                                                :href="route('menu.edit', $menu->id_menu)"
                                                title="Ubah" aria-label="Ubah {{ $menu->nama_menu }}" />
                                            <x-button varian="outline-danger" ukuran="ikon" ikon="trash-2"
                                                title="Hapus" aria-label="Hapus {{ $menu->nama_menu }}"
                                                data-action="{{ route('menu.destroy', $menu->id_menu) }}"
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

    <x-modal />
@endsection
