<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Sistem Penomoran Surat</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white">
<div class="grid min-h-screen lg:grid-cols-2">
    {{-- Panel kiri: identitas sistem --}}
    <section class="relative hidden flex-col justify-between overflow-hidden bg-navy-800 p-10 text-white lg:flex xl:p-16">
        <div class="absolute -bottom-40 -right-40 size-[28rem] rounded-full border border-white/10"></div>
        <div class="absolute -bottom-24 -right-24 size-[20rem] rounded-full border border-white/10"></div>

        <div class="relative flex items-center gap-3">
            <img src="{{ asset('images/logo.png') }}" alt="Logo Diskominsa" class="size-11 rounded-xl bg-white object-contain p-1.5">
            <span class="leading-tight">
                <span class="block text-sm font-semibold">Diskominsa</span>
                <span class="block max-w-[16rem] text-xs text-white/70">Dinas Komunikasi, Informatika dan Persandian</span>
            </span>
        </div>

        <div class="relative max-w-lg">
            <h1 class="text-4xl font-bold leading-tight tracking-tight xl:text-5xl">
                Sistem Penomoran<br>Surat Keluar
            </h1>
            <p class="mt-4 max-w-md text-base leading-relaxed text-white/75">Pengelolaan nomor dan arsip surat keluar Diskominsa.</p>
        </div>

        <p class="relative text-xs text-white/60">&copy; {{ now()->year }} Diskominsa</p>
    </section>

    {{-- Panel kanan: formulir --}}
    <section class="flex items-center justify-center px-6 py-12 sm:px-10">
        <div class="w-full max-w-sm" x-data="{ showPassword: false }">
            <div class="mb-10 flex items-center gap-3 lg:hidden">
                <img src="{{ asset('images/logo.png') }}" alt="" class="size-10 rounded-lg border border-slate-200 object-contain p-1">
                <span class="leading-tight">
                    <span class="block text-sm font-semibold text-navy-800">Diskominsa</span>
                    <span class="block text-xs text-slate-500">Sistem Penomoran Surat</span>
                </span>
            </div>

            <h2 class="text-2xl font-bold tracking-tight text-navy-800">Masuk ke akun</h2>
            <p class="mt-1.5 text-sm text-slate-500">Gunakan akun internal Diskominsa.</p>

            @if(session('status'))
                <div class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm text-emerald-700" role="status">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="mt-5 rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
                @csrf

                <x-field label="Alamat email">
                    <x-input type="email" name="email" value="{{ old('email') }}" placeholder="nama@diskominsa.go.id" required autofocus autocomplete="username" class="py-2.5" />
                </x-field>

                <x-field label="Kata sandi">
                    <div class="relative">
                        <x-input x-bind:type="showPassword ? 'text' : 'password'" type="password" name="password" placeholder="Masukkan kata sandi" required autocomplete="current-password" class="py-2.5 pr-24" />
                        <button type="button" @click="showPassword = ! showPassword"
                                class="absolute inset-y-0 right-0 px-3 text-xs font-medium text-slate-500 hover:text-slate-800"
                                x-bind:aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                            <span x-text="showPassword ? 'Sembunyikan' : 'Tampilkan'">Tampilkan</span>
                        </button>
                    </div>
                </x-field>

                <div class="flex items-center justify-between gap-3 text-sm">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-slate-600">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                        <span>Ingat saya</span>
                    </label>
                    @if(Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="font-medium text-primary-700 hover:underline">Lupa kata sandi?</a>
                    @endif
                </div>

                <button type="submit"
                        class="w-full rounded-lg bg-gold-400 px-4 py-3 text-sm font-semibold text-navy-800 transition hover:bg-primary-700 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2">
                    Masuk
                </button>
            </form>

            <p class="mt-10 text-center text-xs text-slate-400">&copy; {{ now()->year }} Diskominsa - Sistem internal</p>
        </div>
    </section>
</div>
</body>
</html>
