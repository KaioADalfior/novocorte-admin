{{-- Modal genérico controlado por evento: <x-modal name="novo-cliente" title="...">...</x-modal>
     Abrir: $dispatch('open-modal', 'novo-cliente') --}}
@props(['name', 'title', 'show' => false, 'maxWidth' => 'max-w-lg'])
<div x-data="{ open: @js((bool) $show) }"
     @open-modal.window="if ($event.detail === @js($name)) open = true"
     @close-modal.window="if ($event.detail === @js($name)) open = false"
     @keydown.escape.window="open = false">
    <template x-teleport="body">
        <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center bg-zinc-950/50 p-4 sm:items-center" role="dialog" aria-modal="true">
            <div class="card max-h-[90vh] w-full {{ $maxWidth }} overflow-y-auto p-6" @click.outside="open = false" x-show="open" x-transition>
                <div class="mb-5 flex items-start justify-between gap-4">
                    <h3 class="text-base font-semibold text-zinc-900">{{ $title }}</h3>
                    <button type="button" class="text-zinc-400 hover:text-zinc-600" @click="open = false" aria-label="Fechar"><x-icon name="x" class="size-5" /></button>
                </div>
                {{ $slot }}
            </div>
        </div>
    </template>
</div>
