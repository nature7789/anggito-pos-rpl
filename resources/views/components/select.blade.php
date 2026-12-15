{{--
    Dropdown (DESIGN 4). Pilihan terpilih dan pesan error validasi diisi otomatis.
    Pemakaian: <x-select label="Kategori" name="id_kategori" placeholder="Pilih kategori"
                   :options="$kategori->pluck('nama_kategori', 'id_kategori')" :selected="$menu->id_kategori ?? null" />
    options: daftar [nilai => teks]
--}}
@props([
    'label' => null,
    'name',
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'id' => null,
])

@php
    $id = $id ?? $name;
    $pesanError = isset($errors) ? $errors->first($name) : null;
    $terpilih = (string) old($name, $selected);
@endphp

<div>
    @if ($label)
        <label for="{{ $id }}" class="mb-1.5 block text-[13px] font-medium text-muted">{{ $label }}</label>
    @endif

    <select id="{{ $id }}" name="{{ $name }}"
        @if ($pesanError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->class([
            'h-11 w-full rounded-xl border bg-surface-alt px-3.5 text-sm text-ink outline-none transition',
            'focus:border-primary focus:ring-3 focus:ring-primary/30',
            'border-danger' => $pesanError,
            'border-line' => ! $pesanError,
        ]) }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $nilai => $teks)
            <option value="{{ $nilai }}" @selected($terpilih === (string) $nilai)>{{ $teks }}</option>
        @endforeach
    </select>

    @if ($pesanError)
        <p id="{{ $id }}-error" class="mt-1.5 text-[13px] text-danger">{{ $pesanError }}</p>
    @endif
</div>
