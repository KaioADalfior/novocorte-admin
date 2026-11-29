@props(['title' => null])
<x-layouts.base :title="$title">
    <div class="grid min-h-full lg:grid-cols-2">
        <div class="flex flex-col justify-center px-6 py-12 sm:px-12 lg:px-20">
            <div class="mx-auto w-full max-w-sm">
                <div class="mb-10 flex items-center gap-3">
                    <span class="grid size-10 place-items-center rounded-xl bg-zinc-950 text-white"><x-icon name="shield" /></span>
                    <span>
                        <span class="block text-lg font-semibold tracking-tight">{{ config('app.name') }}</span>
                        <span class="block text-xs text-zinc-500">Painel administrativo da plataforma</span>
                    </span>
                </div>
                {{ $slot }}
            </div>
        </div>
        <div class="relative hidden overflow-hidden bg-zinc-950 lg:block">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_30%_20%,rgba(99,102,241,0.35),transparent_55%),radial-gradient(circle_at_80%_80%,rgba(244,63,94,0.15),transparent_50%)]"></div>
            <div class="relative flex h-full flex-col justify-end p-16 text-white">
                <p class="max-w-md text-3xl font-semibold leading-tight tracking-tight">Acesso restrito aos administradores da plataforma.</p>
                <p class="mt-4 max-w-md text-sm text-zinc-400">Senha e código do app autenticador em todo acesso. Tudo fica registrado.</p>
            </div>
        </div>
    </div>
</x-layouts.base>
