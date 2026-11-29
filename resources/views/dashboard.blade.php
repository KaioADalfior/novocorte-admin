@php $me = auth()->user(); $L = \App\Support\Labels::class; @endphp
<x-layouts.admin title="Visão geral">
    <x-page-header title="Visão geral da plataforma" :subtitle="'Olá, '.$me->name.'. Você entra como '.$me->roleLabel().'.'">
        <x-slot:actions>
            @if ($me->allows('tenants:escrever'))
                <a href="{{ route('tenants.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Nova barbearia</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($health === null || ($health['status'] ?? '') !== 'ok')
        <div class="mb-6 flex items-center gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <x-icon name="alert" class="size-5" /> O SaaS respondeu com problema no banco de dados. Verifique o servidor.
        </div>
    @elseif ($health['rotina_diaria']['atrasada'] ?? false)
        <div class="mb-6 flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <x-icon name="clock" class="size-5" />
            A rotina diária de cobrança não roda há mais de 26 h (última: {{ $L::date($health['rotina_diaria']['ultima_execucao'] ?? null) }}).
            Confira o Agendador de Tarefas do SaaS (<span class="font-mono">php artisan schedule:run</span>).
        </div>
    @endif

    @if ($metrics)
        @php $st = $metrics['barbearias']['por_status']; @endphp
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Barbearias" :value="$metrics['barbearias']['total']" icon="building" tone="indigo" :hint="'+'.$metrics['barbearias']['novas_30_dias'].' nos últimos 30 dias'" />
            <x-stat-card label="Ativas" :value="$st['active'] ?? 0" icon="check" tone="emerald" />
            <x-stat-card label="Bloqueadas / suspensas" :value="($st['blocked'] ?? 0).' / '.($st['suspended'] ?? 0)" icon="alert" tone="rose" hint="Bloqueio manual / suspensão" />
            <x-stat-card label="Receita recorrente (MRR)" :value="$L::money($metrics['receita_mensal_recorrente_centavos'])" icon="wallet" tone="emerald" hint="Assinaturas pagantes, por mês" />
            <x-stat-card label="Em período de teste" :value="$metrics['assinaturas_em_teste']" icon="clock" tone="amber" />
            <x-stat-card label="Agendamentos no mês" :value="$metrics['agendamentos_no_mes']" icon="calendar" />
            <x-stat-card label="Usuários ativos (30 dias)" :value="$metrics['usuarios_ativos_30_dias']" icon="users" />
            <x-stat-card label="Credencial do painel" :value="$whoami['credencial']['dias_para_expirar'].' dias'" icon="key"
                         :tone="$whoami['credencial']['dias_para_expirar'] < 15 ? 'rose' : 'zinc'" :hint="'Nível '.$whoami['credencial']['nivel_rotulo'].' · expira '.$L::date($whoami['credencial']['expira_em'], 'd/m/Y')" />
        </div>
    @endif

    <div class="mt-8 grid gap-6 xl:grid-cols-3">
        @if ($me->allows('tenants:ler'))
            <div class="card overflow-hidden xl:col-span-2">
                <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4">
                    <h2 class="text-sm font-semibold text-zinc-900">Barbearias recentes</h2>
                    <a href="{{ route('tenants.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Ver todas</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-zinc-100">
                        <thead class="bg-zinc-50/60"><tr><th class="table-head">Barbearia</th><th class="table-head">Plano</th><th class="table-head">Cadastro</th><th class="table-head">Status</th></tr></thead>
                        <tbody class="divide-y divide-zinc-100">
                            @forelse ($recent as $t)
                                <tr class="hover:bg-zinc-50/60">
                                    <td class="table-cell">
                                        <a href="{{ route('tenants.show', $t['uuid']) }}" class="font-medium text-zinc-900 hover:text-indigo-600">{{ $t['nome'] }}</a>
                                        <span class="block font-mono text-xs text-zinc-400">{{ $t['slug'] }}</span>
                                    </td>
                                    <td class="table-cell">{{ $t['plano']['nome'] ?? '—' }}
                                        @if ($t['assinatura_status']) <span class="block text-xs text-zinc-400">{{ $L::SUBSCRIPTION_STATUS[$t['assinatura_status']] ?? $t['assinatura_status'] }}</span> @endif
                                    </td>
                                    <td class="table-cell whitespace-nowrap">{{ $L::date($t['criada_em'], 'd/m/Y') }}</td>
                                    <td class="table-cell"><x-status kind="tenant" :value="$t['status']" /></td>
                                </tr>
                            @empty
                                <x-empty-row colspan="4">Nenhuma barbearia cadastrada ainda.</x-empty-row>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if ($plans)
            <div class="card p-5">
                <h2 class="text-sm font-semibold text-zinc-900">Assinaturas ativas por plano</h2>
                @php $max = max(1, collect($plans)->max('assinaturas_ativas')); @endphp
                <ul class="mt-5 space-y-4">
                    @foreach ($plans as $plan)
                        <li>
                            <div class="mb-1.5 flex justify-between text-sm"><span class="text-zinc-700">{{ $plan['nome'] }}</span><span class="tabular-nums font-medium">{{ $plan['assinaturas_ativas'] ?? 0 }}</span></div>
                            <div class="h-2 rounded-full bg-zinc-100"><div class="h-2 rounded-full bg-indigo-500" style="width: {{ round(($plan['assinaturas_ativas'] ?? 0) / $max * 100) }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-6 text-xs text-zinc-400">SaaS {{ $health['versao'] ?? '' }} · respondeu em {{ $L::date($health['horario'] ?? null, 'H:i:s') }}</p>
            </div>
        @endif
    </div>
</x-layouts.admin>
