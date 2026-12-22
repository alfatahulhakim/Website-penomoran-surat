<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Diskominsa') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50">
    <main class="grid min-h-screen place-items-center p-6">
        <section class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <a href="{{ route('login') }}" class="mb-6 flex items-center gap-3">
                <img src="{{ asset('images/logo.png') }}" alt="" class="size-10 rounded-lg border border-slate-200 bg-white object-contain p-1">
                <span class="leading-tight">
                    <span class="block text-sm font-semibold text-navy-800">Diskominsa</span>
                    <span class="block text-xs text-slate-500">Ruang kerja internal</span>
                </span>
            </a>
            {{ $slot }}
        </section>
    </main>
</body>
</html>
