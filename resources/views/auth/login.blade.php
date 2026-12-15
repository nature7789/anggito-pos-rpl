{{--
    LoginView (class diagram SRS 4.5.2.1)
    - tampilkanFormLogin()      : halaman ini, ditampilkan oleh AuthController::showLogin()
    - sesuaikanFormByRole(role) : method Alpine, dipanggil saat role dipilih
    - submitLogin()             : method Alpine, dipanggil saat form dikirim
    - tampilkanPesanError(pesan): toast pojok kanan atas + pesan di bawah input (komponen S1-03)
--}}
@extends('layouts.guest')

@section('judul', 'Login')

@section('konten')
    @php($errorRole = $errors->first('role'))

    <div class="flex min-h-screen">
        {{-- Panel brand kiri 45% (DESIGN 3.2) --}}
        <div class="relative hidden w-[45%] items-center justify-center overflow-hidden bg-primary p-12 text-white lg:flex">
            <span class="absolute -top-20 -left-20 size-72 rounded-full bg-sage/30"></span>
            <span class="absolute -right-24 -bottom-28 size-96 rounded-full bg-cream/20"></span>
            <span class="absolute right-16 top-24 size-24 rounded-full bg-sage/25"></span>

            <div class="relative text-center">
                <span class="mx-auto flex size-20 items-center justify-center rounded-3xl bg-white/15">
                    <i data-lucide="coffee" class="size-10"></i>
                </span>
                <h1 class="mt-6 text-4xl font-bold">Spera POS</h1>
                <p class="mt-2 text-lg text-white/80">Street Coffee Tambak Boyo</p>
            </div>
        </div>

        {{-- Form login kanan 55% --}}
        <div class="flex flex-1 items-center justify-center p-6">
            <div class="w-full max-w-[420px]"
                x-data="{
                    inputUsername: @js(old('username', '')),
                    inputPassword: '',
                    pilihanRole: @js(old('role', '')),
                    tampilPassword: false,
                    sedangMengirim: false,
                    sesuaikanFormByRole(role) {
                        this.pilihanRole = role;
                    },
                    submitLogin() {
                        this.sedangMengirim = true;
                    },
                }">
                <x-card class="p-8">
                    <h2 class="text-2xl font-semibold text-ink">Masuk ke Spera POS</h2>

                    <form method="POST" action="{{ route('login.proses') }}" class="mt-6 space-y-5"
                        x-on:submit="submitLogin()" novalidate>
                        @csrf

                        {{-- Pilihan role: segmented control Kasir | Admin/Pemilik (SRS 4.1 SCP-001 a) --}}
                        <div>
                            <span id="label-role" class="mb-1.5 block text-[13px] font-medium text-muted">Role</span>
                            <div role="radiogroup" aria-labelledby="label-role"
                                @if ($errorRole) aria-invalid="true" aria-describedby="role-error" @endif
                                @class([
                                    'grid grid-cols-2 gap-1 rounded-xl border bg-surface-alt p-1',
                                    'border-danger' => $errorRole,
                                    'border-line' => ! $errorRole,
                                ])>
                                @foreach (['kasir' => 'Kasir', 'admin' => 'Admin/Pemilik'] as $nilaiRole => $labelRole)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="role" value="{{ $nilaiRole }}" class="peer sr-only"
                                            x-model="pilihanRole" x-on:change="sesuaikanFormByRole('{{ $nilaiRole }}')"
                                            @checked(old('role') === $nilaiRole)>
                                        <span class="flex h-10 items-center justify-center rounded-lg text-sm font-semibold text-muted transition
                                            hover:text-ink peer-checked:bg-primary peer-checked:text-white peer-checked:shadow-card
                                            peer-focus-visible:ring-3 peer-focus-visible:ring-primary/30">
                                            {{ $labelRole }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @if ($errorRole)
                                <p id="role-error" class="mt-1.5 text-[13px] text-danger">{{ $errorRole }}</p>
                            @endif
                        </div>

                        <x-input label="Username" name="username" autocomplete="username" autofocus
                            x-model="inputUsername" />

                        <x-input label="Password" name="password" type="password" autocomplete="current-password"
                            x-model="inputPassword" x-bind:type="tampilPassword ? 'text' : 'password'">
                            <x-slot:akhiran>
                                <button type="button" x-on:click="tampilPassword = ! tampilPassword"
                                    x-bind:aria-label="tampilPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                                    aria-label="Tampilkan password"
                                    class="mr-2 flex size-8 shrink-0 items-center justify-center rounded-lg text-muted transition hover:text-ink
                                        focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary/30">
                                    <span x-show="! tampilPassword"><i data-lucide="eye" class="size-[18px]"></i></span>
                                    <span x-show="tampilPassword" x-cloak><i data-lucide="eye-off" class="size-[18px]"></i></span>
                                </button>
                            </x-slot:akhiran>
                        </x-input>

                        <x-button type="submit" ukuran="lg" class="w-full" x-bind:disabled="sedangMengirim">Login</x-button>
                    </form>
                </x-card>
            </div>
        </div>
    </div>
@endsection
