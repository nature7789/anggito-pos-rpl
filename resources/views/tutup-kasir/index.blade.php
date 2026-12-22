{{--
    TutupKasirView (class diagram SRS 4.5.2.5), atribut uangFisik, keterangan
    - tampilkanTotalTunaiIdeal()      : kartu "Total Tunai Seharusnya" (TutupKasirController::hitungTotalTunaiIdeal)
    - tampilkanSelisih()              : pratinjau Alpine "Lebih / Kurang / Pas" saat uang fisik diketik;
                                        nilai resmi dihitung server (TutupKasirController::hitungSelisih)
    - tampilkanPeringatanAnomali()    : kotak merah jika selisih > 10% (keterangan wajib),
                                        dan badge "Anomali" pada data tersimpan
    - tampilkanNotifikasi(pesan)      : toast pojok kanan atas (komponen x-toast di layout)
--}}
@extends('layouts.app')

@section('judul', 'Tutup Kasir')

@section('konten')
    @php
        $rupiah = fn (int $nilai): string => 'Rp '.number_format($nilai, 0, ',', '.');
    @endphp

    <div class="mx-auto max-w-[720px] space-y-6">
        @if ($tutupKasir)
            {{-- Hari ini sudah ditutup: tampilkan data tersimpan, tanpa form (keputusan C1) --}}
            @php($selisih = $tutupKasir->selisih)
            <x-card>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-ink">Tutup kasir hari ini sudah dilakukan</h2>
                        <p class="mt-0.5 text-sm text-muted">
                            {{ $tutupKasir->tanggal->format('d/m/Y') }} · oleh {{ $tutupKasir->user->nama }}
                        </p>
                    </div>
                    @if ($tutupKasir->isAnomali())
                        <x-badge varian="habis">Anomali</x-badge>
                    @endif
                </div>

                <dl class="mt-5 grid grid-cols-2 gap-y-2 text-sm">
                    <dt class="text-muted">Total Tunai Seharusnya</dt>
                    <dd class="text-right font-semibold text-ink tabular-nums">{{ $rupiah($tutupKasir->total_kas) }}</dd>
                    <dt class="text-muted">Uang Fisik</dt>
                    <dd class="text-right font-semibold text-ink tabular-nums">{{ $rupiah($tutupKasir->uang_fisik) }}</dd>
                    <dt class="text-muted">Selisih</dt>
                    <dd @class([
                        'text-right font-semibold tabular-nums',
                        'text-sage-dark' => $selisih === 0,
                        'text-ink' => $selisih > 0,
                        'text-danger' => $selisih < 0,
                    ]) data-selisih>
                        @if ($selisih === 0)
                            Pas, tidak ada selisih
                        @elseif ($selisih > 0)
                            Lebih {{ $rupiah($selisih) }}
                        @else
                            Kurang {{ $rupiah(-$selisih) }}
                        @endif
                    </dd>
                </dl>

                @if ($tutupKasir->keterangan)
                    <div class="mt-4 border-t border-line pt-4">
                        <p class="text-[13px] font-medium text-muted">Keterangan</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-ink">{{ $tutupKasir->keterangan }}</p>
                    </div>
                @endif

                @if ($tutupKasir->isAnomali())
                    <div role="alert" class="mt-4 flex items-start gap-3 rounded-xl border border-danger/30 bg-danger-soft p-4">
                        <i data-lucide="triangle-alert" class="size-5 shrink-0 text-danger"></i>
                        <p class="text-sm text-ink">Selisih lebih dari 10% dari total kas dan dicatat sebagai anomali untuk audit.</p>
                    </div>
                @endif
            </x-card>
        @else
            <div x-data="{
                    totalKas: @js($totalTunaiIdeal),
                    uangFisik: @js((string) old('uang_fisik', '')),
                    mengirim: false,
                    get terisi() { return /^\d+$/.test(String(this.uangFisik).trim()); },
                    get selisih() { return Number(this.uangFisik) - this.totalKas; },
                    get anomali() { return this.terisi && Math.abs(this.selisih) * 10 > this.totalKas; },
                    rupiah(n) { return 'Rp ' + Math.abs(n).toLocaleString('id-ID'); },
                }" class="space-y-6">
                {{-- tampilkanTotalTunaiIdeal() --}}
                <x-card>
                    <p class="text-[13px] font-medium text-muted">Total Tunai Seharusnya</p>
                    <p class="mt-1 text-2xl font-bold text-ink tabular-nums" data-total-tunai>{{ $rupiah($totalTunaiIdeal) }}</p>
                    <p class="mt-1 text-sm text-muted">Dari transaksi Tunai tanggal {{ today()->format('d/m/Y') }}</p>
                </x-card>

                <x-card>
                    <form method="POST" action="{{ route('tutup-kasir.simpan') }}" class="space-y-4" novalidate
                        x-on:submit="mengirim = true">
                        @csrf
                        <x-input label="Uang Fisik" name="uang_fisik" type="number" min="0" step="1"
                            inputmode="numeric" prefix="Rp" x-model="uangFisik" />

                        {{-- tampilkanSelisih() --}}
                        <div x-show="terisi" class="flex items-baseline justify-between" aria-live="polite">
                            <span class="text-sm font-medium text-muted">Selisih</span>
                            <span class="text-xl font-bold tabular-nums"
                                x-bind:class="selisih === 0 ? 'text-sage-dark' : (selisih < 0 ? 'text-danger' : 'text-ink')"
                                x-text="selisih === 0 ? 'Pas, tidak ada selisih' : (selisih > 0 ? 'Lebih ' : 'Kurang ') + rupiah(selisih)"></span>
                        </div>

                        {{-- tampilkanPeringatanAnomali() --}}
                        <div x-show="anomali" x-cloak role="alert"
                            class="flex items-start gap-3 rounded-xl border border-danger/30 bg-danger-soft p-4">
                            <i data-lucide="triangle-alert" class="size-5 shrink-0 text-danger"></i>
                            <p class="text-sm text-ink">Selisih lebih dari 10% dari total kas. Keterangan wajib diisi dan akan dicatat sebagai anomali.</p>
                        </div>

                        @php($errorKeterangan = $errors->first('keterangan'))
                        <div>
                            <label for="keterangan" class="mb-1.5 block text-[13px] font-medium text-muted">
                                Keterangan <span x-show="! anomali">(jika ada selisih)</span><span x-show="anomali" x-cloak class="text-danger">(wajib)</span>
                            </label>
                            <textarea id="keterangan" name="keterangan" rows="3"
                                @if ($errorKeterangan) aria-invalid="true" aria-describedby="keterangan-error" @endif
                                @class([
                                    'w-full rounded-xl border bg-surface-alt px-3.5 py-2.5 text-sm text-ink outline-none transition',
                                    'focus:border-primary focus:ring-3 focus:ring-primary/30',
                                    'border-danger' => $errorKeterangan,
                                    'border-line' => ! $errorKeterangan,
                                ])>{{ old('keterangan') }}</textarea>
                            @if ($errorKeterangan)
                                <p id="keterangan-error" class="mt-1.5 text-[13px] text-danger">{{ $errorKeterangan }}</p>
                            @endif
                        </div>

                        <div class="flex justify-end pt-2">
                            <x-button type="submit" x-bind:disabled="mengirim">Simpan</x-button>
                        </div>
                    </form>
                </x-card>
            </div>
        @endif
    </div>
@endsection
