@props(['tone' => 'zinc'])
@php
    $tones = [
        'zinc' => 'bg-zinc-100 text-zinc-700 ring-zinc-200',
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'amber' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'rose' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'indigo' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        'sky' => 'bg-sky-50 text-sky-700 ring-sky-200',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset '.($tones[$tone] ?? $tones['zinc'])]) }}>{{ $slot }}</span>
