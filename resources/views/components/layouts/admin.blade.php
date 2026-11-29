@props(['title' => null])
@php $me = auth()->user(); @endphp
<x-layouts.base :title="$title">
    <div x-data="{ open: false }" class="min-h-full">
        <div x-cloak x-show="open" class="fixed inset-0 z-30 bg-zinc-950/60 lg:hidden" @click="open = false"></div>
        <aside :class="open && 'translate-x-0!'"
               class="fixed inset-y-0 left-0 z-40 flex w-68 -translate-x-full flex-col bg-zinc-950 px-4 py-5 transition-transform lg:translate-x-0">
            <div class="mb-8 flex items-center gap-3 px-2">
                <span class="grid size-9 place-items-center rounded-xl bg-indigo-500 text-white"><x-icon name="shield" class="size-5" /></span>
                <div>
                    <p class="text-sm font-semibold text-white">{{ config('app.name') }}</p>
                    <p class="text-xs text-zinc-500">{{ $me->roleLabel() }}</p>
                </div>
            </div>
            <nav class="flex-1 space-y-1 overflow-y-auto">
                <x-nav-link dark :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="home">Visão geral</x-nav-link>
                @if ($me->allows('tenants:ler'))
                    <x-nav-link dark :href="route('tenants.index')" :active="request()->routeIs('tenants.*')" icon="building">Barbearias</x-nav-link>
                @endif
                @if ($me->allows('cobranca:ler'))
                    <x-nav-link dark :href="route('invoices.index')" :active="request()->routeIs('invoices.*')" icon="wallet">Faturas</x-nav-link>
                @endif
                @if ($me->allows('planos:ler'))
                    <x-nav-link dark :href="route('plans.index')" :active="request()->routeIs('plans.*')" icon="chart">Planos</x-nav-link>
                @endif

                <p class="px-3 pt-6 pb-2 text-[11px] font-semibold tracking-wider text-zinc-600 uppercase">Segurança</p>
                @if ($me->allows('auditoria:ler'))
                    <x-nav-link dark :href="route('audit.index')" :active="request()->routeIs('audit.*')" icon="shield">Auditoria do SaaS</x-nav-link>
                @endif
                @if ($me->allows('seguranca:ler'))
                    <x-nav-link dark :href="route('lockouts.index')" :active="request()->routeIs('lockouts.*')" icon="alert">Logins bloqueados</x-nav-link>
                @endif

                <p class="px-3 pt-6 pb-2 text-[11px] font-semibold tracking-wider text-zinc-600 uppercase">Plataforma</p>
                @if ($me->allows('config:ler'))
                    <x-nav-link dark :href="route('releases.index')" :active="request()->routeIs('releases.*')" icon="check">Versões</x-nav-link>
                    <x-nav-link dark :href="route('settings.edit')" :active="request()->routeIs('settings.*')" icon="cog">Configurações</x-nav-link>
                @endif
                @if ($me->isOwner())
                    <x-nav-link dark :href="route('admins.index')" :active="request()->routeIs('admins.*')" icon="users">Administradores</x-nav-link>
                    <x-nav-link dark :href="route('panel-audit.index')" :active="request()->routeIs('panel-audit.*')" icon="list">Auditoria do painel</x-nav-link>
                @endif
                <x-nav-link dark :href="route('account.edit')" :active="request()->routeIs('account.*')" icon="key">Minha conta</x-nav-link>
            </nav>
            <div class="border-t border-white/10 pt-3">
                <div class="flex items-center justify-between gap-2 px-2">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-white">{{ $me->name }}</p>
                        <p class="truncate text-xs text-zinc-500">{{ $me->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg p-2 text-zinc-400 hover:bg-white/5 hover:text-white" title="Sair" aria-label="Sair"><x-icon name="logout" class="size-5" /></button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="lg:pl-68">
            <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-zinc-200 bg-white/80 px-4 backdrop-blur lg:hidden">
                <button type="button" class="btn-ghost p-2" @click="open = true" aria-label="Abrir menu"><x-icon name="menu" /></button>
                <span class="text-sm font-semibold">Painel da plataforma</span>
            </header>
            <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-10">
                <x-one-time-secret />
                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.base>
