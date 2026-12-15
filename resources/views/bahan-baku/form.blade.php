{{--
    FormBahanBakuView (class diagram SRS 4.5.2.4), tampil sebagai modal di bahan-baku/index.
    Atribut: inputNama (nama_bahan), inputSatuan (satuan), inputStokAwal (stok),
             inputStokMinimum (stok_minimum), inputHargaBeli (harga_beli)
    - tampilkanForm()           : tampilkanForm() di x-data bahan-baku/index (kosong = tambah, terisi = ubah)
    - tampilkanPesanError(pesan): pesan di bawah input + toast (komponen S1-03)
    Harus di-include di dalam x-data bahan-baku/index.
--}}
<div x-show="bukaForm" x-cloak
    x-on:keydown.escape.window="bukaForm && tutupForm()"
    class="fixed inset-0 z-40 flex items-center justify-center p-4"
    role="dialog" aria-modal="true" aria-labelledby="judul-form-bahan">
    {{-- Overlay ink 40% --}}
    <div class="absolute inset-0 bg-ink/40" x-on:click="tutupForm()"></div>

    <div class="relative max-h-[calc(100vh-2rem)] w-full max-w-lg overflow-y-auto rounded-[20px] bg-surface p-6 shadow-card">
        <h2 id="judul-form-bahan" class="text-lg font-semibold text-ink"
            x-text="modeUbah ? 'Ubah Bahan Baku' : 'Tambah Bahan Baku'">Tambah Bahan Baku</h2>

        <form method="POST" x-bind:action="action" class="mt-5 space-y-5" novalidate>
            @csrf
            {{-- Tambah = POST ke store, ubah = PUT ke update --}}
            <input type="hidden" name="_method" value="POST" x-bind:value="modeUbah ? 'PUT' : 'POST'">
            {{-- Hanya untuk membuka kembali modal ubah jika validasi gagal --}}
            <input type="hidden" name="id_bahan_baku" x-bind:value="idBahan">

            <x-input label="Nama Bahan" name="nama_bahan" maxlength="50" x-model="inputNama" />

            <x-select label="Satuan" name="satuan" placeholder="Pilih satuan"
                :options="['gram' => 'gram', 'ml' => 'ml', 'pcs' => 'pcs']" x-model="inputSatuan" />

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="stok" class="mb-1.5 block text-[13px] font-medium text-muted"
                        x-text="modeUbah ? 'Stok' : 'Stok Awal'">Stok Awal</label>
                    <x-input name="stok" type="number" min="0" step="0.01" inputmode="decimal" x-model="inputStokAwal">
                        <x-slot:akhiran>
                            <span class="pr-3.5 text-sm text-muted" x-text="inputSatuan"></span>
                        </x-slot:akhiran>
                    </x-input>
                </div>

                <x-input label="Stok Minimum" name="stok_minimum" type="number" min="0" step="0.01"
                    inputmode="decimal" x-model="inputStokMinimum">
                    <x-slot:akhiran>
                        <span class="pr-3.5 text-sm text-muted" x-text="inputSatuan"></span>
                    </x-slot:akhiran>
                </x-input>
            </div>

            <div>
                {{-- Harga beli per satu satuan (per gram / ml / pcs) --}}
                <label for="harga_beli" class="mb-1.5 block text-[13px] font-medium text-muted"
                    x-text="'Harga Beli per ' + (inputSatuan || 'satuan')">Harga Beli per satuan</label>
                <x-input name="harga_beli" type="number" prefix="Rp" min="1" step="1" inputmode="numeric"
                    x-model="inputHargaBeli" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-button varian="outline" x-on:click="tutupForm()">Batal</x-button>
                <x-button type="submit">Simpan</x-button>
            </div>
        </form>
    </div>
</div>
