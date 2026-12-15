{{--
    DaftarBahanBakuView (class diagram SRS 4.5.2.4), atribut daftarBahan
    - tampilkanDaftar()                       : tabel di bawah
    - tampilkanPeringatanMenipis(namaBahan)   : baris kuning + badge "Menipis"; toast
                                                "Stok [Nama Bahan] menipis, segera belanja!" setelah simpan
    - tampilkanKonfirmasiHapus()              : tombol Hapus membuka <x-modal />
    - tampilkanNotifikasi(pesan)              : toast pojok kanan atas (komponen x-toast di layout)
    Form tambah/ubah (FormBahanBakuView) ada di bahan-baku/form.blade.php, tampil sebagai modal.
--}}
@extends('layouts.app')

@section('judul', 'Kelola Data Bahan Baku & Resep')

@section('konten')
    @php
        // 1000.00 → "1.000", 12.50 → "12,5"
        $formatAngka = function ($nilai): string {
            $teks = number_format((float) $nilai, 2, ',', '.');

            return rtrim(rtrim($teks, '0'), ',');
        };

        // Jika validasi gagal, modal dibuka lagi dengan isian lama
        $adaError = $errors->any();
        $idUbahLama = old('id_bahan_baku');
        $modeUbahLama = $adaError && filled($idUbahLama);
    @endphp

    {{-- x-data: wilayah Alpine untuk tombol Tambah/Ubah/Hapus dan modal form --}}
    <div x-data="{
            bukaForm: @js($adaError),
            modeUbah: @js($modeUbahLama),
            action: @js($modeUbahLama ? route('bahan-baku.update', (int) $idUbahLama) : route('bahan-baku.store')),
            idBahan: @js($modeUbahLama ? (string) $idUbahLama : ''),
            inputNama: @js(old('nama_bahan', '')),
            inputSatuan: @js(old('satuan', '')),
            inputStokAwal: @js(old('stok', '')),
            inputStokMinimum: @js(old('stok_minimum', '')),
            inputHargaBeli: @js(old('harga_beli', '')),
            tampilkanForm(bahan = null) {
                this.modeUbah = bahan !== null;
                this.action = bahan ? bahan.action : @js(route('bahan-baku.store'));
                this.idBahan = bahan ? String(bahan.id) : '';
                this.inputNama = bahan ? bahan.nama : '';
                this.inputSatuan = bahan ? bahan.satuan : '';
                this.inputStokAwal = bahan ? bahan.stok : '';
                this.inputStokMinimum = bahan ? bahan.stokMinimum : '';
                this.inputHargaBeli = bahan ? bahan.hargaBeli : '';
                this.bukaForm = true;
            },
            tutupForm() {
                // Pesan error lama ikut tertutup: halaman dimuat ulang tanpa error
                if (@js($adaError)) {
                    window.location.href = @js(route('bahan-baku.index'));
                    return;
                }
                this.bukaForm = false;
            },
        }" class="space-y-6">
        <div class="flex flex-wrap justify-end gap-3">
            @if (Route::has('resep.index'))
                <x-button varian="outline" :href="route('resep.index')" ikon="book-open">Mapping Resep</x-button>
            @endif
            <x-button ikon="plus" x-on:click="tampilkanForm()">Tambah Bahan Baku</x-button>
        </div>

        <x-card class="overflow-hidden p-0">
            @if ($daftarBahan->isEmpty())
                <div class="flex flex-col items-center justify-center gap-3 px-6 py-16 text-center">
                    <span class="flex size-14 items-center justify-center rounded-full bg-surface-alt text-muted">
                        <i data-lucide="package" class="size-7"></i>
                    </span>
                    <p class="text-base font-semibold text-ink">Belum ada bahan baku</p>
                    <x-button ikon="plus" x-on:click="tampilkanForm()">Tambah Bahan Baku</x-button>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface-alt text-[13px] text-muted">
                            <tr>
                                <th scope="col" class="px-6 py-3 font-medium">Nama Bahan</th>
                                <th scope="col" class="px-6 py-3 font-medium">Satuan</th>
                                <th scope="col" class="px-6 py-3 text-right font-medium">Stok</th>
                                <th scope="col" class="px-6 py-3 text-right font-medium">Stok Minimum</th>
                                <th scope="col" class="px-6 py-3 text-right font-medium">Harga Beli</th>
                                <th scope="col" class="px-6 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($daftarBahan as $bahan)
                                @php($menipis = $bahan->isStokMenipis())
                                <tr @class([
                                    'transition',
                                    'bg-warning-soft/60' => $menipis,
                                    'hover:bg-primary-soft/40' => ! $menipis,
                                ])>
                                    <td class="px-6 py-3 font-medium text-ink">{{ $bahan->nama_bahan }}</td>
                                    <td class="px-6 py-3 text-muted">{{ $bahan->satuan }}</td>
                                    <td class="px-6 py-3 text-right tabular-nums">
                                        <span class="inline-flex items-center justify-end gap-2">
                                            @if ($menipis)
                                                <x-badge varian="menipis">Menipis</x-badge>
                                            @endif
                                            <span @class(['font-semibold', 'text-warning' => $menipis, 'text-ink' => ! $menipis])>
                                                {{ $formatAngka($bahan->stok) }}
                                            </span>
                                        </span>
                                    </td>
                                    <td class="px-6 py-3 text-right text-muted tabular-nums">{{ $formatAngka($bahan->stok_minimum) }}</td>
                                    <td class="px-6 py-3 text-right text-ink tabular-nums">
                                        Rp {{ number_format($bahan->harga_beli, 0, ',', '.') }}
                                        <span class="text-muted">/ {{ $bahan->satuan }}</span>
                                    </td>
                                    <td class="px-6 py-3">
                                        <div class="flex justify-end gap-2">
                                            <x-button varian="outline-primary" ukuran="ikon" ikon="pencil"
                                                title="Ubah" aria-label="Ubah {{ $bahan->nama_bahan }}"
                                                data-bahan="{{ json_encode([
                                                    'id' => $bahan->id_bahan_baku,
                                                    'action' => route('bahan-baku.update', $bahan->id_bahan_baku),
                                                    'nama' => $bahan->nama_bahan,
                                                    'satuan' => $bahan->satuan,
                                                    'stok' => (float) $bahan->stok,
                                                    'stokMinimum' => (float) $bahan->stok_minimum,
                                                    'hargaBeli' => $bahan->harga_beli,
                                                ]) }}"
                                                x-on:click="tampilkanForm(JSON.parse($el.dataset.bahan))" />
                                            <x-button varian="outline-danger" ukuran="ikon" ikon="trash-2"
                                                title="Hapus" aria-label="Hapus {{ $bahan->nama_bahan }}"
                                                data-action="{{ route('bahan-baku.destroy', $bahan->id_bahan_baku) }}"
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

        @include('bahan-baku.form')
    </div>

    <x-modal judul="Hapus Bahan Baku" pesan="Yakin ingin menghapus bahan baku ini?" />
@endsection
