{{--
    PengeluaranView (class diagram SRS 4.5.2.5), atribut inputKategori, inputNominal (kolom jumlah),
    inputKeterangan, inputTanggal
    - tampilkanFormPengeluaran()   : form di bawah (PengeluaranController::create)
    - tampilkanPesanError(pesan)   : pesan di bawah input + toast error; isian lama tetap (old)
    - tampilkanNotifikasi(pesan)   : toast "Pengeluaran berhasil dicatat" (komponen x-toast di layout)
--}}
@extends('layouts.app')

@section('judul', 'Pengeluaran Operasional')

@section('konten')
    @php($hariIni = today()->toDateString())

    <x-card class="mx-auto max-w-[720px]">
        <h2 class="text-lg font-semibold text-ink">Catat Pengeluaran</h2>

        <form method="POST" action="{{ route('pengeluaran.store') }}" class="mt-5 space-y-4" novalidate
            x-data="{ mengirim: false }" x-on:submit="mengirim = true">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <x-select label="Kategori" name="kategori" placeholder="Pilih kategori"
                    :options="array_combine($daftarKategori, $daftarKategori)" />

                <x-input label="Tanggal" name="tanggal" type="date" :value="$hariIni" max="{{ $hariIni }}" />
            </div>

            <x-input label="Nominal" name="jumlah" type="number" prefix="Rp" min="1" step="1" inputmode="numeric" />

            <x-input label="Keterangan (opsional)" name="keterangan" maxlength="255"
                placeholder="misal: beli es batu 2 karung" />

            <div class="flex justify-end pt-2">
                <x-button type="submit" x-bind:disabled="mengirim">Simpan</x-button>
            </div>
        </form>
    </x-card>
@endsection
