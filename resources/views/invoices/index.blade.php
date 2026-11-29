@php $L = \App\Support\Labels::class; @endphp
<x-layouts.admin title="Faturas">
    <x-page-header title="Faturas" subtitle="Cobrança das assinaturas de todas as barbearias." />

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat-card label="Em aberto" :value="$L::money($page['totais']['em_aberto_centavos'])" icon="wallet" tone="indigo" />
        <x-stat-card label="Vencidas" :value="$L::money($page['totais']['vencidas_centavos'])" icon="alert" :tone="$page['totais']['vencidas_centavos'] ? 'rose' : 'zinc'" />
        <x-stat-card label="Recebido no mês" :value="$L::money($page['totais']['pagas_no_mes_centavos'])" icon="check" tone="emerald" />
    </div>

    <x-filter-bar>
        <div>
            <label for="status" class="field-label">Status</label>
            <select id="status" name="status" class="field-input">
                <option value="">Todos</option>
                @foreach ($L::INVOICE_STATUS as $value => [$label])
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:w-64">
            <label for="barbearia" class="field-label">Barbearia</label>
            <select id="barbearia" name="barbearia" class="field-input">
                <option value="">Todas</option>
                @foreach ($tenants as $uuid => $name)
                    <option value="{{ $uuid }}" @selected(($filters['barbearia'] ?? '') === $uuid)>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div><label for="de" class="field-label">Vencimento de</label><input id="de" name="de" type="date" value="{{ $filters['de'] ?? '' }}" class="field-input"></div>
        <div><label for="ate" class="field-label">até</label><input id="ate" name="ate" type="date" value="{{ $filters['ate'] ?? '' }}" class="field-input"></div>
    </x-filter-bar>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-100">
                <thead class="bg-zinc-50/60"><tr><th class="table-head">Fatura</th><th class="table-head">Vencimento</th><th class="table-head">Valor</th><th class="table-head">Status</th><th class="table-head"></th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($page['dados'] as $invoice)
                        @include('invoices._row', ['invoice' => $invoice, 'showTenant' => true])
                    @empty
                        <x-empty-row colspan="5">Nenhuma fatura encontrada.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <x-pager :pagina="$page['pagina']" />
</x-layouts.admin>
