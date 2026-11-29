@php $me = auth()->user(); $L = \App\Support\Labels::class; $limits = \App\Http\Controllers\Saas\PlanController::LIMITS; $features = \App\Http\Controllers\Saas\PlanController::FEATURES; $intervals = \App\Http\Controllers\Saas\PlanController::INTERVALS; @endphp
<x-layouts.admin title="Planos">
    <x-page-header title="Planos" subtitle="Preços, limites e funcionalidades oferecidos às barbearias.">
        <x-slot:actions>
            @if ($me->allows('planos:escrever'))
                <a href="{{ route('plans.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Novo plano</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($plans as $plan)
            <div class="card flex flex-col p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-zinc-900">{{ $plan['nome'] }}</h2>
                        <p class="font-mono text-xs text-zinc-400">{{ $plan['slug'] }}</p>
                    </div>
                    <div class="flex gap-1">
                        @unless ($plan['ativo']) <x-badge>Inativo</x-badge> @endunless
                        @unless ($plan['publico']) <x-badge tone="amber">Oculto</x-badge> @endunless
                    </div>
                </div>
                <p class="mt-4 text-2xl font-semibold tabular-nums">{{ $L::money($plan['preco_centavos']) }} <span class="text-sm font-normal text-zinc-500">/ {{ strtolower($intervals[$plan['periodicidade']] ?? $plan['periodicidade']) }}</span></p>
                <p class="mt-1 text-xs text-zinc-500">{{ $plan['dias_teste'] }} dias de teste · {{ $plan['assinaturas_ativas'] ?? 0 }} assinatura(s) ativa(s)</p>
                @if ($plan['descricao']) <p class="mt-3 text-sm text-zinc-600">{{ $plan['descricao'] }}</p> @endif
                <ul class="mt-4 space-y-1.5 text-sm">
                    @foreach ($limits as $key => $label)
                        <li class="text-zinc-700">{{ $label }}: <span class="font-medium">{{ $L::limit($plan['limites'][$key] ?? null) }}</span></li>
                    @endforeach
                </ul>
                <ul class="mt-3 space-y-1 text-sm">
                    @foreach ($features as $key => $label)
                        <li class="flex items-center gap-2 {{ ($plan['funcionalidades'][$key] ?? false) ? 'text-zinc-700' : 'text-zinc-400 line-through' }}"><x-icon name="check" class="size-4" /> {{ $label }}</li>
                    @endforeach
                </ul>
                @if ($me->allows('planos:escrever'))
                    <div class="mt-auto pt-5"><a href="{{ route('plans.edit', $plan['id']) }}" class="btn-secondary w-full">Editar</a></div>
                @endif
            </div>
        @empty
            <p class="text-sm text-zinc-500">Nenhum plano cadastrado.</p>
        @endforelse
    </div>
</x-layouts.admin>
