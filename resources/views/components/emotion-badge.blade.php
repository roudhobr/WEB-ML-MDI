@props(['emotion' => 'neutral', 'label' => null, 'showDot' => true])

@php
    $meta = \App\Support\Emotion::get($emotion);
    $text = $label ?? $meta['label'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold']) }}
      style="background: {{ $meta['color'] }}14; border-color: {{ $meta['color'] }}3d; color: {{ $meta['color'] }}">
    @if ($showDot)
        <span class="h-1.5 w-1.5 rounded-full" style="background: {{ $meta['color'] }}"></span>
    @endif
    {{ $text }}
</span>
