@props(['href', 'active' => false, 'icon', 'dark' => false])
@php
    $classes = $dark
        ? ($active ? 'bg-white/10 text-white' : 'text-zinc-400 hover:bg-white/5 hover:text-white')
        : ($active ? 'bg-[var(--brand)]/10 text-[var(--brand)]' : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900');
@endphp
<a href="{{ $href }}" {{ $attributes->merge(['class' => 'nav-item '.$classes]) }} @if($active) aria-current="page" @endif>
    <x-icon :name="$icon" class="size-5 shrink-0" />
    <span>{{ $slot }}</span>
</a>
