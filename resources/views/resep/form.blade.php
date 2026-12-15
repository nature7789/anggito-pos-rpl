{{--
    Form resep satu menu (bagian dari MappingResepView, class diagram SRS 4.5.2.4)
    Atribut: pilihMenu (id_menu), pilihBahan (resep[i][id_bahan_baku]), inputTakaran (resep[i][jumlah_bahan])
    - tampilkanFormResep()       : form ini, kosong (Buat Resep) atau terisi (Ubah Resep)
    - tampilkanPesanError(pesan) : pesan di bawah baris yang salah + toast
    Baris bahan ditambah/dihapus dengan Alpine; semua baris dikirim sekali lewat "Simpan Resep".
--}}
@extends('layouts.app')

@section('judul', $daftarResep->isEmpty() ? 'Buat Resep' : 'Ubah Resep')

@section('konten')
    @php
        $modeUbah = $daftarResep->isNotEmpty();

        // Isi awal baris: input lama (validasi gagal) → resep tersimpan → satu baris kosong
        $inputLama = old('resep');
        if (is_array($inputLama)) {
            $barisAwal = collect(array_values($inputLama))->map(fn ($baris, $i) => [
                'id_bahan_baku' => (string) (is_array($baris) ? ($baris['id_bahan_baku'] ?? '') : ''),
                'jumlah_bahan' => (string) (is_array($baris) ? ($baris['jumlah_bahan'] ?? '') : ''),
            ]);
        } elseif ($modeUbah) {
            $barisAwal = $daftarResep->map(fn ($resep) => [
                'id_bahan_baku' => (string) $resep->id_bahan_baku,
                'jumlah_bahan' => (string) (float) $resep->jumlah_bahan,
            ]);
        } else {
            $barisAwal = collect([['id_bahan_baku' => '', 'jumlah_bahan' => '']]);
        }

        // Pesan error per baris ikut disimpan di baris, agar tetap menempel saat baris lain dihapus
        $barisAwal = $barisAwal->values()->map(fn ($baris, $i) => $baris + [
            'kunci' => $i,
            'errorBahan' => $errors->first("resep.$i.id_bahan_baku"),
            'errorTakaran' => $errors->first("resep.$i.jumlah_bahan"),
        ]);

        $errorResep = $errors->first('resep');
    @endphp

    <x-card class="max-w-[720px]">
        {{-- Menu yang dipilih (pilihMenu) --}}
        <div class="mb-6 flex flex-wrap items-center gap-3 border-b border-line pb-4">
            <span class="text-base font-semibold text-ink">{{ $menu->nama_menu }}</span>
            <span class="text-sm text-muted">{{ $menu->kategori->nama_kategori }}</span>
            <x-badge :varian="$menu->status === 'Aktif' ? 'aktif' : 'hidden'">{{ $menu->status }}</x-badge>
        </div>

        <form method="POST" novalidate
            action="{{ $modeUbah ? route('resep.update', $menu->id_menu) : route('resep.store') }}"
            x-data="{
                baris: @js($barisAwal),
                satuanBahan: @js($daftarBahan->pluck('satuan', 'id_bahan_baku')),
                kunciBerikut: @js($barisAwal->count()),
                tambahBaris() {
                    this.baris.push({ kunci: this.kunciBerikut++, id_bahan_baku: '', jumlah_bahan: '', errorBahan: '', errorTakaran: '' });
                },
                hapusBaris(indeks) {
                    this.baris.splice(indeks, 1);
                },
            }">
            @csrf
            @if ($modeUbah)
                @method('PUT')
            @else
                <input type="hidden" name="id_menu" value="{{ $menu->id_menu }}">
            @endif

            <div class="hidden grid-cols-[1fr_180px_auto] gap-3 pb-1.5 text-[13px] font-medium text-muted md:grid">
                <span>Bahan Baku</span>
                <span>Takaran</span>
                <span class="w-[76px]"></span>
            </div>

            <div class="space-y-3">
                <template x-for="(item, indeks) in baris" x-bind:key="item.kunci">
                    <div>
                        <div class="grid gap-3 md:grid-cols-[1fr_180px_auto]">
                            {{-- pilihBahan --}}
                            <select x-bind:name="`resep[${indeks}][id_bahan_baku]`" x-model="item.id_bahan_baku"
                                aria-label="Bahan baku"
                                x-bind:class="item.errorBahan ? 'border-danger' : 'border-line'"
                                class="h-11 w-full rounded-xl border bg-surface-alt px-3.5 text-sm text-ink outline-none transition focus:border-primary focus:ring-3 focus:ring-primary/30">
                                <option value="">Pilih bahan baku</option>
                                @foreach ($daftarBahan as $bahan)
                                    <option value="{{ $bahan->id_bahan_baku }}">{{ $bahan->nama_bahan }}</option>
                                @endforeach
                            </select>

                            {{-- inputTakaran --}}
                            <div x-bind:class="item.errorTakaran ? 'border-danger' : 'border-line'"
                                class="flex h-11 items-center rounded-xl border bg-surface-alt transition focus-within:border-primary focus-within:ring-3 focus-within:ring-primary/30">
                                <input type="number" step="0.01" min="0.01" inputmode="decimal"
                                    x-bind:name="`resep[${indeks}][jumlah_bahan]`" x-model="item.jumlah_bahan"
                                    aria-label="Takaran"
                                    class="h-full w-full min-w-0 rounded-xl bg-transparent px-3.5 text-sm text-ink outline-none">
                                <span class="pr-3.5 text-sm font-medium text-muted" x-text="satuanBahan[item.id_bahan_baku] ?? ''"></span>
                            </div>

                            <x-button varian="outline-danger" x-on:click="hapusBaris(indeks)"
                                x-bind:disabled="baris.length === 1">Hapus</x-button>
                        </div>
                        <p x-show="item.errorBahan" x-text="item.errorBahan" class="mt-1.5 text-[13px] text-danger"></p>
                        <p x-show="item.errorTakaran" x-text="item.errorTakaran" class="mt-1.5 text-[13px] text-danger"></p>
                    </div>
                </template>
            </div>

            @if ($errorResep)
                <p class="mt-3 text-[13px] text-danger">{{ $errorResep }}</p>
            @endif

            @if ($daftarBahan->isEmpty())
                <p class="mt-3 text-[13px] text-muted">Belum ada bahan baku. Tambahkan bahan baku terlebih dahulu.</p>
            @endif

            <div class="mt-4">
                <x-button varian="ghost" ikon="plus" x-on:click="tambahBaris()">Tambah Bahan</x-button>
            </div>

            <div class="mt-8 flex justify-end gap-3">
                <x-button varian="outline" :href="route('resep.index')">Batal</x-button>
                <x-button type="submit">Simpan Resep</x-button>
            </div>
        </form>
    </x-card>
@endsection
