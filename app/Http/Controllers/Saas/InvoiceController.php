<?php

namespace App\Http\Controllers\Saas;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InvoiceController extends SaasController
{
    public const METHODS = ['pix' => 'Pix', 'boleto' => 'Boleto', 'cartao' => 'Cartão', 'transferencia' => 'Transferência', 'dinheiro' => 'Dinheiro', 'outro' => 'Outro'];

    public function index(Request $request): View
    {
        $filters = $request->only(['status', 'barbearia', 'de', 'ate', 'page']);

        return view('invoices.index', [
            'page' => $this->saas()->get('invoices', $filters + ['por_pagina' => 20]),
            'filters' => $filters,
            'tenants' => $this->tenantOptions(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function pay(Request $request, string $number): RedirectResponse
    {
        $key = preg_match('/^[A-Za-z0-9\-]{8,100}$/', (string) $request->input('idempotency_key')) ? $request->input('idempotency_key').'-'.$number : null;
        $result = $this->write('invoice.paid', $number, fn ($s) => $s->post('invoices/'.rawurlencode($number).'/pay', [
            'paga_em' => (string) $request->input('paga_em'),
            'forma_pagamento' => (string) $request->input('forma_pagamento'),
        ], $key));

        return back()->with($result['ja_estava_paga'] ?? false ? 'warning' : 'success',
            ($result['ja_estava_paga'] ?? false) ? "A fatura {$number} já estava paga." : "Pagamento da fatura {$number} registrado.");
    }

    public function cancel(string $number): RedirectResponse
    {
        $this->write('invoice.canceled', $number, fn ($s) => $s->post('invoices/'.rawurlencode($number).'/cancel'));

        return back()->with('success', "Fatura {$number} cancelada.");
    }
}
