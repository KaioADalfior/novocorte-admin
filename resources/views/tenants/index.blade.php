@php $me = auth()->user(); $L = \App\Support\Labels::class; @endphp
<x-layouts.admin title="Barbearias">
    <x-page-header title="Barbearias" subtitle="Todos os estabelecimentos da plataforma.">
        <x-slot:actions>
            @if ($me->allows('tenants:escrever'))
                <a href="{{ route('tenants.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Nova barbearia</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-filter-bar>
        <div class="sm:w-72">
            <label for="busca" class="field-label">Buscar</label>
            <input id="busca" name="busca" value="{{ $filters['busca'] ?? '' }}" placeholder="Nome ou identificador" class="field-input">
        </div>
        <div>
            <label for="status" class="field-label">Status</label>
            <select id="status" name="status" class="field-input">
                <option value="">Todos</option>
                @foreach ($L::TENANT_STATUS as $value => [$label])
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        @if ($plans)
            <div>
                <label for="plano_id" class="field-label">Plano</label>
                <select id="plano_id" name="plano_id" class="field-input">
                    <option value="">Todos</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan['id'] }}" @selected((string) ($filters['plano_id'] ?? '') === (string) $plan['id'])>{{ $plan['nome'] }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </x-filter-bar>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-100">
                <thead class="bg-zinc-50/60"><tr>
                    <th class="table-head">Barbearia</th><th class="table-head">Cadastro</th><th class="table-head">Plano</th><th class="table-head">Status</th><th class="table-head"><span class="sr-only">Ações</span></th>
                </tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($page['dados'] as $t)
                        <tr class="hover:bg-zinc-50/60">
                            <td class="table-cell">
                                <a href="{{ route('tenants.show', $t['uuid']) }}" class="font-medium text-zinc-900 hover:text-indigo-600">{{ $t['nome'] }}</a>
                                <span class="block font-mono text-xs text-zinc-400">/{{ $t['slug'] }}</span>
                            </td>
                            <td class="table-cell whitespace-nowrap">{{ $L::date($t['criada_em'], 'd/m/Y') }}</td>
                            <td class="table-cell">{{ $t['plano']['nome'] ?? '—' }}
                                @if ($t['assinatura_status']) <span class="block text-xs text-zinc-400">{{ $L::SUBSCRIPTION_STATUS[$t['assinatura_status']] ?? $t['assinatura_status'] }}</span> @endif
                            </td>
                            <td class="table-cell"><x-status kind="tenant" :value="$t['status']" /></td>
                            <td class="table-cell text-right whitespace-nowrap">
                                <a href="{{ route('tenants.show', $t['uuid']) }}" class="btn-ghost px-3 py-1.5">Ver</a>
                                @if ($me->allows('tenants:escrever'))
                                    <a href="{{ route('tenants.edit', $t['uuid']) }}" class="btn-ghost px-3 py-1.5">Editar</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <x-empty-row colspan="5">Nenhuma barbearia encontrada.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <x-pager :pagina="$page['pagina']" />
</x-layouts.admin>
