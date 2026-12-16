{{--
    Modal konfirmasi hapus (SRS 5.1.1 b, DESIGN 4).
    Pasang sekali di halaman:  <x-modal />
    Buka dari tombol:          <x-button varian="danger" ikon="trash-2"
                                   x-on:click="$dispatch('buka-modal-hapus', { action: '{{ route('menu.destroy', $menu->id_menu) }}' })">Hapus</x-button>
    Tombol pembuka harus berada di dalam elemen ber-x-data, karena Alpine hanya
    memasang x-on:click di dalam wilayah x-data.
    Tombol "Hapus" di modal mengirim form DELETE ke alamat action tersebut.
    Pesan boleh dikirim lewat event: $dispatch('buka-modal-hapus', { action: '...', pesan: '...' }).
    Pesan selalu ditampilkan dengan x-text (bukan x-html), jadi nama berisi HTML tetap tampil sebagai teks.
--}}
@props([
    'judul' => 'Hapus Menu',
    'pesan' => 'Yakin ingin menghapus menu ini?',
    'nama' => 'hapus',
])

<div x-data="{ buka: false, action: '', pesan: @js($pesan) }"
    x-on:buka-modal-{{ $nama }}.window="buka = true; action = $event.detail.action; pesan = $event.detail.pesan ?? @js($pesan)"
    x-on:keydown.escape.window="buka = false"
    x-show="buka" x-cloak
    class="fixed inset-0 z-40 flex items-center justify-center p-4"
    role="dialog" aria-modal="true" aria-labelledby="judul-modal-{{ $nama }}">
    {{-- Overlay ink 40% --}}
    <div class="absolute inset-0 bg-ink/40" x-on:click="buka = false"></div>

    <div class="relative w-full max-w-sm rounded-[20px] bg-surface p-6 text-center shadow-card">
        <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-danger-soft">
            <i data-lucide="triangle-alert" class="size-6 text-danger"></i>
        </span>
        <h2 id="judul-modal-{{ $nama }}" class="mt-4 text-lg font-semibold text-ink">{{ $judul }}</h2>
        <p class="mt-2 text-sm text-muted" x-text="pesan">{{ $pesan }}</p>

        <form method="POST" x-bind:action="action" class="mt-6 flex justify-center gap-3">
            @csrf
            @method('DELETE')
            <x-button varian="outline" x-on:click="buka = false">Batal</x-button>
            <x-button varian="danger" type="submit">Hapus</x-button>
        </form>
    </div>
</div>
