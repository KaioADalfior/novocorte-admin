@php
    $initial = collect(['success', 'error', 'warning'])
        ->filter(fn ($t) => session()->has($t))
        ->map(fn ($t) => ['type' => $t, 'message' => session($t)])
        ->values();
@endphp
<div x-data="toaster(@js($initial))" class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4 sm:items-end sm:pr-6" aria-live="polite">
    <template x-for="t in items" :key="t.id">
        <div x-transition.opacity.duration.200ms
             class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl border bg-white px-4 py-3 shadow-lg"
             :class="{ 'border-emerald-200': t.type === 'success', 'border-rose-200': t.type === 'error', 'border-amber-200': t.type === 'warning' }">
            <span class="mt-0.5 size-2 shrink-0 rounded-full"
                  :class="{ 'bg-emerald-500': t.type === 'success', 'bg-rose-500': t.type === 'error', 'bg-amber-500': t.type === 'warning' }"></span>
            <p class="flex-1 text-sm text-zinc-700" x-text="t.message"></p>
            <button type="button" class="text-zinc-400 hover:text-zinc-600" @click="dismiss(t.id)" aria-label="Fechar">
                <x-icon name="x" class="size-4" />
            </button>
        </div>
    </template>
</div>
