@php $me = auth()->user(); $L = \App\Support\Labels::class; $open = in_array($invoice['status'], ['pending', 'overdue'], true); @endphp
<tr class="hover:bg-zinc-50/60">
    <td class="table-cell">
        <span class="font-mono text-xs whitespace-nowrap text-zinc-700">{{ $invoice['numero'] }}</span>
        @if (($showTenant ?? false) && $invoice['barbearia'])
            <a href="{{ route('tenants.show', $invoice['barbearia']['uuid']) }}" class="block font-medium text-zinc-900 hover:text-indigo-600">{{ $invoice['barbearia']['nome'] }}</a>
        @endif
    </td>
    <td class="table-cell whitespace-nowrap">{{ $L::date($invoice['vencimento'], 'd/m/Y') }}</td>
    <td class="table-cell"><x-money :cents="$invoice['valor_centavos']" /></td>
    <td class="table-cell">
        <x-status kind="invoice" :value="$invoice['status']" />
        @if ($invoice['paga_em']) <span class="block text-xs text-zinc-400">{{ $L::date($invoice['paga_em'], 'd/m/Y') }} · {{ \App\Http\Controllers\Saas\InvoiceController::METHODS[$invoice['forma_pagamento']] ?? $invoice['forma_pagamento'] }}</span> @endif
    </td>
    <td class="table-cell text-right whitespace-nowrap">
        @if ($open && $me->allows('cobranca:escrever'))
            <x-confirm-form :action="route('invoices.pay', $invoice['numero'])" :title="'Registrar pagamento da '.$invoice['numero']"
                            message="Se a barbearia estiver suspensa por inadimplência, o acesso é liberado automaticamente."
                            button="Marcar paga" confirm="Confirmar pagamento" button-class="btn-ghost px-3 py-1.5 text-emerald-700">
                <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey ?? \Illuminate\Support\Str::uuid() }}">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label" for="paga_em_{{ $invoice['numero'] }}">Data do pagamento</label>
                        <input id="paga_em_{{ $invoice['numero'] }}" name="paga_em" type="date" required max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" class="field-input">
                    </div>
                    <div>
                        <label class="field-label" for="forma_{{ $invoice['numero'] }}">Forma</label>
                        <select id="forma_{{ $invoice['numero'] }}" name="forma_pagamento" class="field-input">
                            @foreach (\App\Http\Controllers\Saas\InvoiceController::METHODS as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </x-confirm-form>
            <x-confirm-form :action="route('invoices.cancel', $invoice['numero'])" tone="danger" :title="'Cancelar a '.$invoice['numero'].'?'"
                            message="A fatura deixa de ser cobrada." button="Cancelar" confirm="Cancelar fatura" button-class="btn-ghost px-3 py-1.5 text-rose-700" />
        @endif
    </td>
</tr>
