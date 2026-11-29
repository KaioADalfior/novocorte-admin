<?php

namespace App\Http\Controllers\Saas;

use Illuminate\View\View;

class DashboardController extends SaasController
{
    public function __invoke(): View
    {
        $admin = auth()->user();
        $saas = $this->saas();

        return view('dashboard', [
            'health' => rescue(fn () => $saas->get('health'), null, report: false),
            'metrics' => $admin->allows('metricas:ler') ? $saas->get('metrics/overview') : null,
            'recent' => $admin->allows('tenants:ler') ? $saas->get('tenants', ['por_pagina' => 6])['dados'] ?? [] : [],
            'plans' => $admin->allows('planos:ler') ? $saas->get('plans')['dados'] ?? [] : [],
            'whoami' => $saas->get('whoami'),
        ]);
    }
}
