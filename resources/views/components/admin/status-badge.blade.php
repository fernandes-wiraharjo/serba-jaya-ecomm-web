@props([
    'tone' => 'slate',
])

@php
    $tones = [
        'amber' => 'bg-amber-50 text-amber-800',
        'emerald' => 'bg-emerald-100 text-emerald-700',
        'red' => 'bg-red-50 text-red-700',
        'slate' => 'bg-slate-100 text-slate-600',
        'sky' => 'bg-sky-50 text-sky-800',
        'teal' => 'bg-teal-50 text-teal-800',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 px-1.5 py-0.5 text-xs font-semibold', $tones[$tone] ?? $tones['slate']]) }}>
    <span class="size-1.5 rounded-full bg-current"></span>
    {{ $slot }}
</span>
