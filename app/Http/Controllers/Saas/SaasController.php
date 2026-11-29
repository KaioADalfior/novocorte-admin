<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Saas\SaasClient;
use App\Support\AdminAudit;

/** Base das telas que mostram/alteram dados do SaaS (sempre pela API). */
abstract class SaasController extends Controller
{
    protected function saas(): SaasClient
    {
        return SaasClient::for(auth()->user());
    }

    /** Alteração no SaaS: executa e, se deu certo, registra também na auditoria do painel. */
    protected function write(string $what, string $target, callable $call): array
    {
        $result = $call($this->saas());
        AdminAudit::log('saas.write', $target, ['acao' => $what]);

        return $result;
    }

    /** Renomeia campos de erro da API para os nomes do formulário (ex.: preco_centavos → preco). */
    protected function mapErrors(array $map, callable $call): mixed
    {
        try {
            return $call();
        } catch (\App\Saas\SaasError $e) {
            if (! $e->isValidation()) {
                throw $e;
            }
            $errors = [];
            foreach ($e->errors as $field => $messages) {
                $errors[$map[$field] ?? $field] = $messages;
            }

            throw new \App\Saas\SaasError($e->status, $e->problem, $e->getMessage(), $errors);
        }
    }

    /** Lista de barbearias para filtros (até 100, por nome). */
    protected function tenantOptions(): array
    {
        $page = $this->saas()->get('tenants', ['por_pagina' => 100]);

        return collect($page['dados'] ?? [])->sortBy('nome')->mapWithKeys(fn ($t) => [$t['uuid'] => $t['nome']])->all();
    }
}
