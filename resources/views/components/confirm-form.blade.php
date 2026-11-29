{{--
    Botão + modal de confirmação com formulário (POST/DELETE/PUT).
    Uso: <x-confirm-form :action="..." method="POST" title="Bloquear?" button="Bloquear" tone="danger">campos extras</x-confirm-form>
--}}
@props([
    'action',
    'method' => 'POST',
    'title',
    'message' => null,
    'button',
    'confirm' => null,
    'tone' => 'primary',
    'buttonClass' => null,
])
@php
    $confirmClass = $tone === 'danger' ? 'btn bg-rose-600 text-white hover:bg-rose-700 focus-visible:ring-rose-500' : 'btn-primary';
    $triggerClass = $buttonClass ?? ($tone === 'danger' ? 'btn border border-rose-200 bg-white text-rose-700 hover:bg-rose-50' : 'btn-secondary');
@endphp
<div x-data="{ open: false, busy: false }" class="inline-block">
    <button type="button" class="{{ $triggerClass }}" @click="open = true">{{ $button }}</button>

    <template x-teleport="body">
        <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center bg-zinc-950/50 p-4 sm:items-center"
             @keydown.escape.window="open = false" role="dialog" aria-modal="true">
            <div class="card w-full max-w-md p-6" @click.outside="open = false" x-show="open" x-transition>
                <h3 class="text-base font-semibold text-zinc-900">{{ $title }}</h3>
                @if ($message)
                    <p class="mt-2 text-sm text-zinc-500">{{ $message }}</p>
                @endif
                <form method="POST" action="{{ $action }}" class="mt-5 space-y-4" @submit="busy = true">
                    @csrf
                    @unless (strtoupper($method) === 'POST') @method($method) @endunless
                    {{ $slot }}
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" class="btn-secondary" @click="open = false">Cancelar</button>
                        <button type="submit" class="{{ $confirmClass }}" :disabled="busy">
                            <span x-show="!busy">{{ $confirm ?? $button }}</span>
                            <span x-cloak x-show="busy">Aguarde…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
