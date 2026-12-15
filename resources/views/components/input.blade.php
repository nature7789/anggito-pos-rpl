{{--
    Input teks (DESIGN 4). Nilai lama (old) dan pesan error validasi diisi otomatis.
    Pemakaian: <x-input label="Nama Menu" name="nama_menu" :value="$menu->nama_menu ?? null" />
               <x-input label="Harga" name="harga" type="number" prefix="Rp" />
               <x-input ...><x-slot:akhiran> tombol </x-slot:akhiran></x-input>
--}}
@props([
    'label' => null,
    'name',
    'type' => 'text',
    'value' => null,
    'prefix' => null,
    'id' => null,
])

@php
    $id = $id ?? $name;
    $pesanError = isset($errors) ? $errors->first($name) : null;
    // Password tidak pernah diisi ulang dari old()
    $nilai = $type === 'password' ? null : old($name, $value);
@endphp

<div>
    @if ($label)
        <label for="{{ $id }}" class="mb-1.5 block text-[13px] font-medium text-muted">{{ $label }}</label>
    @endif

    <div @class([
        'flex h-11 items-center rounded-xl border bg-surface-alt transition',
        'focus-within:border-primary focus-within:ring-3 focus-within:ring-primary/30',
        'border-danger' => $pesanError,
        'border-line' => ! $pesanError,
    ])>
        @if ($prefix)
            <span class="pl-3.5 text-sm font-medium text-muted">{{ $prefix }}</span>
        @endif

        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $nilai }}"
            @if ($pesanError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
            {{ $attributes->merge(['class' => 'h-full w-full min-w-0 rounded-xl bg-transparent px-3.5 text-sm text-ink outline-none placeholder:text-muted/70']) }}>

        {{-- Slot opsional di ujung kanan, mis. tombol tampil/sembunyi password --}}
        @isset($akhiran)
            {{ $akhiran }}
        @endisset
    </div>

    @if ($pesanError)
        <p id="{{ $id }}-error" class="mt-1.5 text-[13px] text-danger">{{ $pesanError }}</p>
    @endif
</div>
