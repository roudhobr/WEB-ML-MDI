<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans">
@php
    $ml = app(\App\Services\MlService::class)->status();
    $navigation = [
        ['match' => ['dashboard'], 'href' => route('dashboard'), 'label' => 'Dashboard', 'icon' => 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75'],
        ['match' => ['predict.*', 'predictions.*'], 'href' => route('predict.create'), 'label' => 'Deteksi Emosi', 'icon' => 'M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316ZM16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z'],
        ['match' => ['history.*'], 'href' => route('history.index'), 'label' => 'Riwayat', 'icon' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
        ['match' => ['evaluation.*'], 'href' => route('evaluation.index'), 'label' => 'Evaluasi Model', 'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z'],
        ['match' => ['documentation'], 'href' => route('documentation'), 'label' => 'Dokumentasi', 'icon' => 'M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25'],
    ];

    $statusDot = $ml['model_ready'] ? 'bg-emerald-400' : ($ml['online'] ? 'bg-amber-400' : 'bg-rose-400');
    $statusLabel = $ml['model_ready'] ? 'Model siap' : ($ml['online'] ? 'Model belum siap' : 'Layanan offline');
@endphp

<div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
    <div class="absolute -top-40 left-1/4 h-[32rem] w-[32rem] rounded-full bg-indigo-600/20 blur-[140px]"></div>
    <div class="absolute right-0 top-1/3 h-[26rem] w-[26rem] rounded-full bg-fuchsia-600/10 blur-[130px]"></div>
    <div class="absolute bottom-0 left-0 h-[24rem] w-[24rem] rounded-full bg-cyan-500/10 blur-[130px]"></div>
    <div class="absolute inset-0 bg-[linear-gradient(to_right,rgba(148,163,184,0.05)_1px,transparent_1px),linear-gradient(to_bottom,rgba(148,163,184,0.05)_1px,transparent_1px)] bg-[size:64px_64px] [mask-image:radial-gradient(ellipse_at_center,black,transparent_75%)]"></div>
</div>

<div data-menu-backdrop class="fixed inset-0 z-40 hidden bg-slate-950/70 backdrop-blur-sm lg:hidden"></div>

<aside data-menu-panel class="fixed inset-y-0 left-0 z-50 hidden w-72 flex-col border-r border-white/10 bg-night-900/95 px-5 py-6 backdrop-blur-xl lg:flex">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-1">
        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 via-violet-500 to-fuchsia-500 text-xl shadow-lg shadow-indigo-950/50">
            🧠
        </span>
        <span>
            <span class="block text-base font-extrabold tracking-tight text-white">FER2013 XAI</span>
            <span class="block text-[11px] font-medium uppercase tracking-[0.18em] text-slate-500">DeepFace · FaceNet</span>
        </span>
    </a>

    <nav class="mt-8 flex-1 space-y-1.5">
        <p class="px-3 pb-2 text-[10px] font-semibold uppercase tracking-[0.2em] text-slate-600">Menu Utama</p>
        @foreach ($navigation as $item)
            <a href="{{ $item['href'] }}"
               class="nav-link {{ request()->routeIs(...$item['match']) ? 'nav-link-active' : '' }}">
                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                </svg>
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>

    <div class="mt-6 space-y-4">
        <div class="rounded-2xl border border-white/10 bg-gradient-to-br from-white/[0.06] to-transparent p-4">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-500">Layanan Model</span>
                <span class="relative flex h-2.5 w-2.5">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full {{ $statusDot }} opacity-60"></span>
                    <span class="relative inline-flex h-2.5 w-2.5 rounded-full {{ $statusDot }}"></span>
                </span>
            </div>
            <p class="mt-2 text-sm font-semibold text-white">{{ $statusLabel }}</p>
            <p class="mt-1 text-xs leading-relaxed text-slate-400">
                {{ $ml['model_ready'] ? 'FaceNet + head FER2013 terhubung.' : ($ml['online'] ? 'Server Python aktif, bobot model belum diekspor.' : 'Server Python (port 8001) belum berjalan.') }}
            </p>
            <a href="{{ route('documentation') }}#menjalankan" class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-indigo-300 hover:text-indigo-200">
                Cara menjalankan
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
            </a>
        </div>

        <div class="rounded-xl border border-white/5 bg-white/[0.02] px-4 py-3">
            <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-600">Tugas XAI</p>
            <p class="mt-1 text-xs text-slate-400">Klasifikasi Emosi FER2013 · Grad-CAM &amp; LIME</p>
        </div>
    </div>
</aside>

<div class="lg:pl-72">
    <header class="sticky top-0 z-30 border-b border-white/5 bg-night-950/80 backdrop-blur-xl">
        <div class="mx-auto flex max-w-7xl items-center gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <button type="button" data-menu-toggle aria-expanded="false" aria-label="Buka menu"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-white/10 bg-white/5 text-slate-300 lg:hidden">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>

            <div class="min-w-0 flex-1">
                <h1 class="truncate text-lg font-bold tracking-tight text-white sm:text-xl">@yield('title', 'Dashboard')</h1>
                <p class="mt-0.5 hidden truncate text-xs text-slate-400 sm:block">@yield('subtitle', 'Sistem klasifikasi emosi wajah dengan penjelasan visual')</p>
            </div>

            <div class="flex items-center gap-2">
                @yield('actions')
                <span class="hidden items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1.5 text-xs font-medium text-slate-300 sm:inline-flex">
                    <span class="h-2 w-2 rounded-full {{ $statusDot }} {{ $ml['model_ready'] ? '' : 'animate-pulse' }}"></span>
                    {{ $ml['model_ready'] ? 'Model aktif' : ($ml['online'] ? 'Model belum siap' : 'Mode simulasi') }}
                </span>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        @if (session('status'))
            <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-400/20 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-2xl border border-rose-400/20 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @yield('content')

        <footer class="mt-12 flex flex-col items-center justify-between gap-2 border-t border-white/5 pb-4 pt-6 text-xs text-slate-500 sm:flex-row">
            <p>&copy; {{ date('Y') }} FER2013 XAI — Explainable Emotion Recognition.</p>
            <p>Laravel {{ app()->version() }} · Tailwind CSS · DeepFace FaceNet · MariaDB</p>
        </footer>
    </main>
</div>

@stack('scripts')
</body>
</html>
