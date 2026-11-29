@php $L = \App\Support\Labels::class; @endphp
<x-layouts.admin title="Auditoria do SaaS">
    <x-page-header title="Auditoria do SaaS" subtitle="O que aconteceu nas barbearias e na plataforma. Detalhes sem dados pessoais." />

    <x-filter-bar>
        @if ($tenants)
            <div class="sm:w-64">
                <label for="barbearia" class="field-label">Barbearia</label>
                <select id="barbearia" name="barbearia" class="field-input">
                    <option value="">Todas</option>
                    @foreach ($tenants as $uuid => $name)
                        <option value="{{ $uuid }}" @selected(($filters['barbearia'] ?? '') === $uuid)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="sm:w-72">
            <label for="acao" class="field-label">Ação</label>
            <select id="acao" name="acao" class="field-input">
                <option value="">Todas</option>
                @foreach ($actions as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['acao'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div><label for="de" class="field-label">De</label><input id="de" name="de" type="date" value="{{ $filters['de'] ?? '' }}" class="field-input"></div>
        <div><label for="ate" class="field-label">Até</label><input id="ate" name="ate" type="date" value="{{ $filters['ate'] ?? '' }}" class="field-input"></div>
    </x-filter-bar>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-100">
                <thead class="bg-zinc-50/60"><tr><th class="table-head">Quando</th><th class="table-head">Ação</th><th class="table-head">Barbearia</th><th class="table-head">Quem</th><th class="table-head">Detalhes</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($page['dados'] as $log)
                        <tr class="align-top">
                            <td class="table-cell whitespace-nowrap">{{ $L::date($log['quando']) }}</td>
                            <td class="table-cell">{{ $log['acao_rotulo'] }}<span class="block font-mono text-xs text-zinc-400">{{ $log['acao'] }}</span></td>
                            <td class="table-cell">
                                @if ($log['barbearia'])
                                    <a href="{{ route('tenants.show', $log['barbearia']['uuid']) }}" class="hover:text-indigo-600">{{ $log['barbearia']['nome'] }}</a>
                                @else <span class="text-zinc-400">Plataforma</span> @endif
                            </td>
                            <td class="table-cell">{{ $log['quem'] }}</td>
                            <td class="table-cell text-xs text-zinc-600">
                                @foreach ($log['detalhes'] as $k => $v)
                                    <span class="block"><span class="text-zinc-400">{{ $k }}:</span> {{ is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (is_bool($v) ? ($v ? 'sim' : 'não') : $v) }}</span>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <x-empty-row colspan="5">Nenhum registro.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <x-pager :pagina="$page['pagina']" />
</x-layouts.admin>
