@props([
    'label',
    'value',
    'hint' => null,
    'emoji' => '📊',
    'accent' => '#818cf8',
])

<div class="card card-pad relative overflow-hidden">
    <div class="absolute -right-6 -top-8 h-24 w-24 rounded-full opacity-20 blur-2xl" style="background: {{ $accent }}"></div>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-500">{{ $label }}</p>
            <p class="mt-2 truncate text-2xl font-extrabold tracking-tight text-white">{{ $value }}</p>
            @if ($hint)
                <p class="mt-1 text-xs text-slate-400">{{ $hint }}</p>
            @endif
        </div>
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-lg"
              style="background: {{ $accent }}1f; border: 1px solid {{ $accent }}33">{{ $emoji }}</span>
    </div>
</div>
