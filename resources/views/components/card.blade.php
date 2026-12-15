{{--
    Kartu putih (DESIGN 4).
    Pemakaian: <x-card>isi</x-card>   atau   <x-card class="max-w-[720px]">isi</x-card>
--}}
<div {{ $attributes->merge(['class' => 'rounded-card bg-surface p-6 shadow-card']) }}>
    {{ $slot }}
</div>
