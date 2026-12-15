{{--
    FormMenuView (class diagram SRS 4.5.2.3)
    Atribut: inputNamaMenu (nama_menu), inputKategori (id_kategori), inputHarga (harga),
             inputGambar (gambar), inputStatus (status)
    - tampilkanFormTambah()     : $menu = null  (MenuController::create)
    - tampilkanFormEdit(menu)   : $menu terisi  (MenuController::edit)
    - tampilkanPesanError(pesan): pesan di bawah input + toast (komponen S1-03)
--}}
@extends('layouts.app')

@section('judul', $menu ? 'Ubah Menu' : 'Tambah Menu')

@section('konten')
    @php
        $modeUbah = $menu !== null;
        $urlGambarLama = $modeUbah && $menu->gambar ? Storage::url($menu->gambar) : null;
        $errorGambar = $errors->first('gambar');
        $errorStatus = $errors->first('status');
        // Saat tambah, status Aktif terpilih sesuai default kolom status (ERD)
        $statusTerpilih = old('status', $menu->status ?? 'Aktif');
    @endphp

    <x-card class="max-w-[720px]">
        <form method="POST" enctype="multipart/form-data" novalidate
            action="{{ $modeUbah ? route('menu.update', $menu->id_menu) : route('menu.store') }}">
            @csrf
            @if ($modeUbah)
                @method('PUT')
            @endif

            <div class="grid gap-6 md:grid-cols-[220px_1fr]">
                {{-- Kiri: upload gambar dengan pratinjau --}}
                <div x-data="{
                        pratinjau: @js($urlGambarLama),
                        pilihGambar(event) {
                            const file = event.target.files[0];
                            this.pratinjau = file ? URL.createObjectURL(file) : @js($urlGambarLama);
                        },
                    }">
                    <span class="mb-1.5 block text-[13px] font-medium text-muted">Gambar</span>
                    <label for="gambar" @class([
                        'flex aspect-square cursor-pointer items-center justify-center overflow-hidden rounded-xl border-2 border-dashed bg-surface-alt transition',
                        'hover:border-primary focus-within:ring-3 focus-within:ring-primary/30',
                        'border-danger' => $errorGambar,
                        'border-line' => ! $errorGambar,
                    ])>
                        <img x-show="pratinjau" x-bind:src="pratinjau" x-cloak alt="Pratinjau gambar menu"
                            class="size-full object-cover">
                        <span x-show="! pratinjau" class="text-muted">
                            <i data-lucide="image" class="size-8"></i>
                        </span>
                        <input id="gambar" name="gambar" type="file" class="sr-only"
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                            x-on:change="pilihGambar($event)"
                            @if ($errorGambar) aria-invalid="true" aria-describedby="gambar-error" @endif>
                    </label>
                    <p class="mt-1.5 text-[13px] text-muted">JPG/PNG, maks 2 MB</p>
                    @if ($errorGambar)
                        <p id="gambar-error" class="mt-1 text-[13px] text-danger">{{ $errorGambar }}</p>
                    @endif
                </div>

                {{-- Kanan: data menu --}}
                <div class="space-y-5">
                    <x-input label="Nama Menu" name="nama_menu" maxlength="50" :value="$menu?->nama_menu" />

                    <x-select label="Kategori" name="id_kategori" placeholder="Pilih kategori"
                        :options="$daftarKategori->pluck('nama_kategori', 'id_kategori')"
                        :selected="$menu?->id_kategori" />

                    <x-input label="Harga" name="harga" type="number" prefix="Rp" min="1" step="1"
                        inputmode="numeric" :value="$menu?->harga" />

                    {{-- Status: segmented control Aktif | Hidden --}}
                    <div>
                        <span id="label-status" class="mb-1.5 block text-[13px] font-medium text-muted">Status</span>
                        <div role="radiogroup" aria-labelledby="label-status"
                            @if ($errorStatus) aria-invalid="true" aria-describedby="status-error" @endif
                            @class([
                                'grid grid-cols-2 gap-1 rounded-xl border bg-surface-alt p-1',
                                'border-danger' => $errorStatus,
                                'border-line' => ! $errorStatus,
                            ])>
                            @foreach (['Aktif', 'Hidden'] as $pilihanStatus)
                                <label class="cursor-pointer">
                                    <input type="radio" name="status" value="{{ $pilihanStatus }}" class="peer sr-only"
                                        @checked($statusTerpilih === $pilihanStatus)>
                                    <span class="flex h-10 items-center justify-center rounded-lg text-sm font-semibold text-muted transition
                                        hover:text-ink peer-checked:bg-primary peer-checked:text-white peer-checked:shadow-card
                                        peer-focus-visible:ring-3 peer-focus-visible:ring-primary/30">
                                        {{ $pilihanStatus }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @if ($errorStatus)
                            <p id="status-error" class="mt-1.5 text-[13px] text-danger">{{ $errorStatus }}</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-8 flex justify-end gap-3">
                <x-button varian="outline" :href="route('menu.index')">Batal</x-button>
                <x-button type="submit">Simpan</x-button>
            </div>
        </form>
    </x-card>
@endsection
