@props([
    'type' => 'success',
])

@php
    $icons = [
        'success' => 'lucide:circle-check',
        'error' => 'lucide:circle-alert',
        'warning' => 'lucide:triangle-alert',
        'info' => 'lucide:info',
    ];

    $tones = [
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
        'error' => 'border-red-200 bg-red-50 text-red-900',
        'warning' => 'border-amber-300 bg-amber-50 text-amber-950',
        'info' => 'border-blue-200 bg-blue-50 text-blue-950',
    ];

    $icon = $icons[$type] ?? $icons['info'];
@endphp

<div {{ $attributes->class(['mb-3 flex items-start gap-2 border p-3 text-sm', $tones[$type] ?? $tones['info']]) }} role="alert">
    <x-icon :name="$icon" />
    <span>{{ $slot }}</span>
</div>
