<?php

namespace App\Http\Controllers\Saas;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanController extends SaasController
{
    public const LIMITS = ['staff' => 'Profissionais', 'clients' => 'Clientes', 'appointments_per_month' => 'Agendamentos por mês', 'services' => 'Serviços'];

    public const FEATURES = ['reports_pdf' => 'Relatórios em PDF', 'commissions' => 'Comissões', 'custom_roles' => 'Papéis personalizados', 'online_booking' => 'Agendamento online', 'whatsapp_booking' => 'Agendamento pelo WhatsApp'];

    public const INTERVALS = ['monthly' => 'Mensal', 'quarterly' => 'Trimestral', 'yearly' => 'Anual'];

    public function index(): View
    {
        return view('plans.index', ['plans' => $this->saas()->get('plans')['dados'] ?? []]);
    }

    public function create(): View
    {
        return view('plans.form', ['plan' => ['periodicidade' => 'monthly', 'dias_teste' => 14, 'ativo' => true, 'publico' => true, 'limites' => [], 'funcionalidades' => []]]);
    }

    public function store(Request $request): RedirectResponse
    {
        $result = $this->mapErrors(['preco_centavos' => 'preco'], fn () => $this->write('plan.created', (string) $request->input('slug'), fn ($s) => $s->post('plans', $this->payload($request))));

        return redirect()->route('plans.index')->with('success', "Plano {$result['plano']['nome']} criado.");
    }

    public function edit(int $plan): View
    {
        $found = collect($this->saas()->get('plans')['dados'] ?? [])->firstWhere('id', $plan);
        abort_unless($found, 404);

        return view('plans.form', ['plan' => $found]);
    }

    public function update(Request $request, int $plan): RedirectResponse
    {
        $result = $this->mapErrors(['preco_centavos' => 'preco'], fn () => $this->write('plan.updated', 'plano #'.$plan, fn ($s) => $s->patch("plans/{$plan}", $this->payload($request))));

        return redirect()->route('plans.index')->with('success', "Plano {$result['plano']['nome']} atualizado.");
    }

    /** Formulário (preço em reais) → API (centavos, limites e funcionalidades completos). */
    private function payload(Request $request): array
    {
        $limits = [];
        foreach (array_keys(self::LIMITS) as $key) {
            $value = $request->input("limites.{$key}");
            $limits[$key] = $value === null || $value === '' ? null : (int) $value;
        }
        $features = [];
        foreach (array_keys(self::FEATURES) as $key) {
            $features[$key] = in_array($key, (array) $request->input('funcionalidades', []), true);
        }
        $price = str_replace(['.', ','], ['', '.'], (string) $request->input('preco', '0'));

        return [
            'nome' => (string) $request->input('nome'),
            'slug' => (string) $request->input('slug'),
            'descricao' => $request->filled('descricao') ? (string) $request->input('descricao') : null,
            'preco_centavos' => is_numeric($price) ? (int) round(((float) $price) * 100) : -1,
            'periodicidade' => (string) $request->input('periodicidade'),
            'dias_teste' => (int) $request->input('dias_teste'),
            'ativo' => $request->boolean('ativo'),
            'publico' => $request->boolean('publico'),
            'ordem' => (int) $request->input('ordem', 0),
            'limites' => $limits,
            'funcionalidades' => $features,
        ];
    }
}
