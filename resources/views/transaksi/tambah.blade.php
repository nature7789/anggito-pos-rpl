{{--
    Modal Tambah Pesanan (bagian POSView: inputCatatan(catatan)).
    Harus di-include di dalam x-data transaksi/index.
--}}
<div x-show="bukaTambah" x-cloak
    x-on:keydown.escape.window="bukaTambah && tutupTambah()"
    class="fixed inset-0 z-40 flex items-center justify-center p-4"
    role="dialog" aria-modal="true" aria-labelledby="judul-tambah-pesanan">
    {{-- Overlay ink 40% --}}
    <div class="absolute inset-0 bg-ink/40" x-on:click="tutupTambah()"></div>

    <div class="relative w-full max-w-md rounded-[20px] bg-surface p-6 shadow-card">
        <h2 id="judul-tambah-pesanan" class="text-lg font-semibold text-ink" x-text="menu ? menu.nama : ''"></h2>
        <p class="mt-1 text-sm font-semibold text-primary" x-text="menu ? menu.harga : ''"></p>

        <form method="POST" x-bind:action="menu ? menu.action : ''" class="mt-5 space-y-5" novalidate>
            @csrf
            {{-- Hanya untuk membuka kembali modal jika validasi gagal --}}
            <input type="hidden" name="id_menu" x-bind:value="menu ? menu.id : ''">

            <x-input label="Jumlah" name="jumlah" type="number" min="1" max="99" step="1"
                inputmode="numeric" x-model="inputJumlah" />

            <x-input label="Catatan (opsional)" name="catatan" maxlength="100"
                placeholder="misal: kurang gula" x-model="inputCatatan" />

            <div class="flex justify-end gap-3 pt-2">
                <x-button varian="outline" x-on:click="tutupTambah()">Batal</x-button>
                <x-button type="submit" ukuran="lg" ikon="plus">Tambah Pesanan</x-button>
            </div>
        </form>
    </div>
</div>
