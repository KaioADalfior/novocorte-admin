<x-layouts.admin title="Auditoria do painel">
    <x-page-header title="Auditoria do painel" subtitle="Entradas, administradores e cada alteração pedida ao SaaS por este painel." />

    <x-filter-bar>
        <div class="sm:w-64">
            <label for="admin" class="field-label">Administrador</label>
            <select id="admin" name="admin" class="field-input">
                <option value="">Todos</option>
                @foreach ($admins as $id => $name)
                    <option value="{{ $id }}" @selected((string) ($filters['admin'] ?? '') === (string) $id)>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:w-64">
            <label for="acao" class="field-label">Ação</label>
            <select id="acao" name="acao" class="field-input">
                <option value="">Todas</option>
                @foreach (\App\Models\AdminAuditLog::LABELS as $value => $label)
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
                <thead class="bg-zinc-50/60"><tr><th class="table-head">Quando</th><th class="table-head">Quem</th><th class="table-head">Ação</th><th class="table-head">Alvo</th><th class="table-head">IP</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="table-cell whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="table-cell">{{ $log->admin_name ?? '—' }}</td>
                            <td class="table-cell">{{ $log->actionLabel() }} @if ($log->metadata['acao'] ?? null) <span class="block font-mono text-xs text-zinc-400">{{ $log->metadata['acao'] }}</span> @endif</td>
                            <td class="table-cell font-mono text-xs">{{ $log->target ?? '—' }}</td>
                            <td class="table-cell font-mono text-xs">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <x-empty-row colspan="5">Nenhum registro.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</x-layouts.admin>
