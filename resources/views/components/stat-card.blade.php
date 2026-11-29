@props(['label', 'value', 'hint' => null, 'icon' => 'chart', 'tone' => 'zinc'])
@php
    $tones = [
        'zinc' => 'bg-zinc-100 text-zinc-600',
        'indigo' => 'bg-indigo-50 text-indigo-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'rose' => 'bg-rose-50 text-rose-600',
        'brand' => 'bg-[var(--brand)]/10 text-[var(--brand)]',
    ];
@endphp
<div class="card p-5">
    <div class="flex items-start justify-between gap-4">
        <div>
            <p class="text-sm font-medium text-zinc-500">{{ $label }}</p>
            <p class="mt-2 text-3xl font-semibold tracking-tight text-zinc-900 tabular-nums">{{ $value }}</p>
        </div>
        <span class="grid size-10 place-items-center rounded-xl {{ $tones[$tone] ?? $tones['zinc'] }}">
            <x-icon :name="$icon" class="size-5" />
        </span>
    </div>
    @if ($hint)
        <p class="mt-3 text-xs text-zinc-500">{{ $hint }}</p>
    @endif
</div>
