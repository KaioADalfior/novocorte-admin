<x-layouts.base title="Acesso negado">
    <div class="grid min-h-full place-items-center px-6">
        <div class="max-w-md text-center">
            <p class="text-sm font-semibold text-indigo-600">403</p>
            <h1 class="mt-2 text-xl font-semibold text-zinc-900">Acesso negado</h1>
            <p class="mt-2 text-sm text-zinc-600">{{ $exception?->getMessage() ?: 'Seu perfil não permite esta ação.' }}</p>
            <a href="{{ url('/') }}" class="btn-primary mt-6">Voltar ao início</a>
        </div>
    </div>
</x-layouts.base>
