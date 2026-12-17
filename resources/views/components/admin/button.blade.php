@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'button',
    'icon' => null,
    'iconWidth' => '1.15rem',
    'iconHeight' => '1.15rem',
    'block' => false,
])

@php
    $variants = [
        'primary' => 'border-transparent bg-teal-700 text-white hover:bg-teal-600',
        'secondary' => 'border-slate-300 bg-white text-slate-900 hover:bg-slate-50',
        'warning' => 'border-amber-500 bg-amber-500 text-amber-950 hover:bg-amber-400',
        'warning-outline' => 'border-amber-500 bg-white text-amber-800 hover:bg-amber-50',
        'danger' => 'border-transparent bg-red-600 text-white hover:bg-red-700',
    ];

    $classes = [
        'inline-flex items-center justify-center gap-1.5 border text-[0.8125rem] leading-tight font-semibold',
        $slot->isEmpty() ? 'size-9 shrink-0 p-0' : 'px-2.5 py-1.5',
        $variants[$variant] ?? $variants['primary'],
        $block ? 'w-full' : null,
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)
            <x-icon :name="$icon" :width="$iconWidth" :height="$iconHeight" />
        @endif
        @if ($slot->isNotEmpty())
            <span>{{ $slot }}</span>
        @endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        @if ($icon)
            <x-icon :name="$icon" :width="$iconWidth" :height="$iconHeight" />
        @endif
        @if ($slot->isNotEmpty())
            <span>{{ $slot }}</span>
        @endif
    </button>
@endif
