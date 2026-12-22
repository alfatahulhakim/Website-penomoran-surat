@props(['title' => 'Dashboard'])
@php
    $user = auth()->user();

    $menu = [
        'Menu utama' => [
            ['label' => 'Beranda', 'icon' => 'home', 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard')],
            ['label' => 'Daftar Surat', 'icon' => 'file-text', 'href' => route('surat.index'), 'active' => request()->routeIs('surat.index', 'surat.show', 'surat.edit')],
            ['label' => 'Daftar Booking', 'icon' => 'bookmark', 'href' => route('surat.bookings'), 'active' => request()->routeIs('surat.bookings')],
            ['label' => 'Booking Nomor', 'icon' => 'plus-circle', 'href' => route('surat.booking.create'), 'active' => request()->routeIs('surat.booking.create')],
            ['label' => 'Terbitkan Surat', 'icon' => 'send', 'href' => route('surat.create'), 'active' => request()->routeIs('surat.create')],
        ],
    ];

    if ($user->isSuperAdmin()) {
        $menu['Pengelolaan'] = [
            ['label' => 'Master Data', 'icon' => 'database', 'href' => route('master.index', 'jenis-surat'), 'active' => request()->routeIs('master.index', 'master.store', 'master.update', 'master.destroy')],
            ['label' => 'Pengguna', 'icon' => 'users', 'href' => route('master.users'), 'active' => request()->routeIs('master.users')],
            ['label' => 'Log Aktivitas', 'icon' => 'activity', 'href' => route('master.logs'), 'active' => request()->routeIs('master.logs')],
            ['label' => 'Pengaturan', 'icon' => 'settings', 'href' => route('master.settings'), 'active' => request()->routeIs('master.settings')],
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#173b70">
    <title>{{ $title }} - {{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full">
<div x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false" class="min-h-screen">

    {{-- Overlay sidebar (mobile) --}}
    <div x-show="sidebar" x-cloak x-transition.opacity @click="sidebar = false"
         class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-gradient-to-b from-navy-800 to-navy-900 text-white shadow-xl transition-transform duration-200 lg:translate-x-0"
       :class="sidebar ? 'translate-x-0' : '-translate-x-full'">
        <a href="{{ route('dashboard') }}" class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
            <img src="{{ asset('images/logo.png') }}" alt="" class="h-8 w-auto rounded-md bg-white p-0.5" onerror="this.style.display='none'">
            <span class="leading-tight">
                <span class="block text-sm font-semibold">Diskominsa</span>
                <span class="block text-xs text-white/60">Penomoran Surat</span>
            </span>
        </a>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
            @foreach($menu as $group => $items)
                <div>
                    <p class="px-3 pb-2 text-xs font-medium text-white/50">{{ $group }}</p>
                    <ul class="space-y-0.5">
                        @foreach($items as $item)
                            <li>
                                <a href="{{ $item['href'] }}"
                                   @class([
                                       'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition',
                                       'bg-white/10 text-white' => $item['active'],
                                       'text-white/70 hover:bg-white/5 hover:text-white' => ! $item['active'],
                                   ])
                                   @if($item['active']) aria-current="page" @endif>
                                    <x-icon :name="$item['icon']" :class="$item['active'] ? 'size-[18px] shrink-0 text-gold-400' : 'size-[18px] shrink-0 text-white/50 group-hover:text-white/80'" />
                                    {{ $item['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="shrink-0 border-t border-white/10 p-4 text-xs text-white/50">
            &copy; {{ now()->year }} Diskominsa
        </div>
    </aside>

    <div class="lg:pl-64">
        {{-- Header --}}
       <header class="topbar-glass sticky top-0 z-30 flex h-16 items-center gap-3 px-4 sm:px-6">
    <button type="button" @click="sidebar = true" class="-ml-1 rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Buka menu">
        <x-icon name="menu" class="size-5" />
    </button>

            <form method="GET" action="{{ route('surat.index') }}" class="relative hidden w-full max-w-xs md:block">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" placeholder="Cari surat..." aria-label="Cari surat"
                       class="block w-full rounded-lg border-slate-200 bg-slate-50 py-2 pl-9 pr-3 text-sm placeholder:text-slate-400 focus:border-primary-500 focus:bg-white focus:ring-primary-500">
            </form>

            <div class="relative ml-auto" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
                <button type="button" @click="open = ! open" class="flex items-center gap-2 rounded-lg px-2 py-1.5 hover:bg-slate-100" :aria-expanded="open">
                    <span class="grid size-8 place-items-center rounded-full bg-primary-100 text-sm font-semibold text-primary-700">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
                    <span class="hidden text-sm font-medium text-slate-700 sm:block">{{ $user->name }}</span>
                    <x-icon name="chevron-down" class="size-4 text-slate-400" />
                </button>

                <div x-show="open" x-cloak x-transition.origin.top.right
                     class="absolute right-0 mt-2 w-60 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg">
                    <div class="border-b border-slate-100 px-4 py-3">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                        <p class="text-xs text-slate-500">{{ $user->isSuperAdmin() ? 'Super Admin' : 'Admin Operator' }}</p>
                    </div>
                    <div class="p-1.5">
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                            <x-icon name="settings" class="text-slate-400" /> Pengaturan profil
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50">
                                <x-icon name="log-out" /> Keluar dari akun
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- Konten --}}
        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:py-8">
            @if(session('success'))
                <div x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 5000)" x-show="visible" x-transition
                     class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">
                    <x-icon name="check-circle" class="mt-0.5 size-5 shrink-0 text-emerald-600" />
                    <p class="flex-1">{{ session('success') }}</p>
                    <button type="button" @click="visible = false" class="text-emerald-600 hover:text-emerald-800" aria-label="Tutup">
                        <x-icon name="x" />
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                    <p class="font-semibold">Periksa kembali data yang diisi:</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}
        </main>

        <footer class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 pb-8 text-xs text-slate-400 sm:px-6">
            <span>&copy; {{ now()->year }} Diskominsa</span>
            <span>Sistem Informasi Penomoran Surat</span>
        </footer>
    </div>
</div>
</body>
</html>
