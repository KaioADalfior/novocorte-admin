@php
    $me = auth()->user(); $L = \App\Support\Labels::class;
    $sub = $tenant['assinatura']; $st = $tenant['status_detalhe']; $uuid = $tenant['uuid'];
    $limitLabels = \App\Http\Controllers\Saas\PlanController::LIMITS;
    $featureLabels = \App\Http\Controllers\Saas\PlanController::FEATURES;
    $openInvoices = collect($invoices)->whereIn('status', ['pending', 'overdue'])->count();
@endphp
<x-layouts.admin :title="$tenant['nome']">
    <div class="mb-2 text-sm"><a href="{{ route('tenants.index') }}" class="text-zinc-500 hover:text-zinc-700">← Barbearias</a></div>
    <x-page-header :title="$tenant['nome']" :subtitle="'Endereço: /'.$tenant['slug'].' · cadastrada em '.$L::date($tenant['criada_em'], 'd/m/Y')">
        <x-slot:actions>
            <x-status kind="tenant" :value="$tenant['status']" />
            @if ($me->allows('tenants:contato'))
                <a href="{{ route('tenants.contact', $uuid) }}" class="btn-secondary">Ver contato</a>
            @endif
            @if ($me->allows('tenants:escrever'))
                <a href="{{ route('tenants.edit', $uuid) }}" class="btn-secondary">Editar</a>
            @endif
            @if ($me->allows('tenants:status'))
                @if ($tenant['status'] === 'blocked')
                    <x-confirm-form :action="route('tenants.unblock', $uuid)" title="Desbloquear esta barbearia?"
                                    message="Os usuários voltam a ter acesso (se não houver suspensão por inadimplência)." button="Desbloquear" />
                @else
                    <x-confirm-form :action="route('tenants.block', $uuid)" tone="danger" title="Bloquear esta barbearia?"
                                    message="Todos os usuários perdem o acesso imediatamente. Os dados são preservados. Pagamento não desfaz o bloqueio." button="Bloquear">
                        <div>
                            <label for="motivo_bloqueio" class="field-label">Motivo (fica registrado na auditoria)</label>
                            <textarea id="motivo_bloqueio" name="motivo" rows="3" required minlength="3" maxlength="500" class="field-input"></textarea>
                        </div>
                    </x-confirm-form>
                @endif
                @if ($tenant['status'] === 'active')
                    <x-confirm-form :action="route('tenants.suspend', $uuid)" tone="danger" title="Suspender esta barbearia?"
                                    message="Ex.: a pedido do dono. Os usuários perdem o acesso até você reativar." button="Suspender">
                        <div>
                            <label for="motivo_suspensao" class="field-label">Motivo</label>
                            <textarea id="motivo_suspensao" name="motivo" rows="3" required minlength="3" maxlength="500" class="field-input"></textarea>
                        </div>
                    </x-confirm-form>
                @elseif ($tenant['status'] === 'suspended' && ! $st['suspensa_por_inadimplencia'])
                    <x-confirm-form :action="route('tenants.reactivate', $uuid)" title="Reativar esta barbearia?" message="Os usuários voltam a ter acesso." button="Reativar" />
                @endif
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($st['motivo'])
        <div class="mb-6 rounded-2xl border {{ $tenant['status'] === 'blocked' ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-amber-200 bg-amber-50 text-amber-800' }} p-4 text-sm">
            <strong>{{ $st['rotulo'] }} em {{ $L::date($st['bloqueada_em'] ?? $st['suspensa_em']) }}:</strong> {{ $st['motivo'] }}
            @if ($st['suspensa_por_inadimplencia']) <span class="block text-xs">A suspensão por inadimplência sai quando a fatura em atraso for paga.</span> @endif
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Profissionais ativos" :value="$tenant['uso']['staff']['uso']" icon="scissors" tone="indigo" :hint="'Limite: '.$L::limit($tenant['uso']['staff']['limite']).($tenant['uso']['staff']['excecao'] ? ' (exceção)' : '')" />
        <x-stat-card label="Clientes ativos" :value="$tenant['uso']['clients']['uso']" icon="users" :hint="'Limite: '.$L::limit($tenant['uso']['clients']['limite'])" />
        <x-stat-card label="Agendamentos no mês" :value="$tenant['uso']['appointments_per_month']['uso']" icon="calendar" :hint="'Limite: '.$L::limit($tenant['uso']['appointments_per_month']['limite'])" />
        <x-stat-card label="Faturas em aberto" :value="$me->allows('cobranca:ler') ? $openInvoices : '—'" icon="wallet" :tone="$openInvoices ? 'amber' : 'zinc'" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            @if ($me->allows('cobranca:ler'))
                <section class="card overflow-hidden">
                    <div class="flex flex-col gap-3 border-b border-zinc-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-sm font-semibold text-zinc-900">Assinatura</h2>
                            <p class="text-sm text-zinc-500">
                                @if ($sub)
                                    {{ $sub['plano']['nome'] ?? '—' }} · {{ $sub['status_rotulo'] }}
                                    @if ($sub['status'] === 'trialing' && $sub['teste_ate']) · teste até {{ $L::date($sub['teste_ate'], 'd/m/Y') }} @endif
                                    @if ($sub['tolerancia_ate']) · carência até {{ $L::date($sub['tolerancia_ate'], 'd/m/Y') }} @endif
                                @else
                                    Sem assinatura
                                @endif
                            </p>
                        </div>
                        @if ($me->allows('cobranca:escrever'))
                            <div class="flex flex-wrap gap-2">
                                <x-confirm-form :action="route('tenants.plan', $uuid)" title="Trocar plano" message="Rebaixar para um plano menor que o uso atual é recusado." button="Trocar plano" confirm="Salvar">
                                    <label for="plano_id" class="field-label">Novo plano</label>
                                    <select id="plano_id" name="plano_id" class="field-input">
                                        @foreach ($plans as $plan)
                                            <option value="{{ $plan['id'] }}" @selected(($sub['plano']['id'] ?? null) === $plan['id'])>{{ $plan['nome'] }} — {{ $L::money($plan['preco_centavos']) }}</option>
                                        @endforeach
                                    </select>
                                </x-confirm-form>
                                @if ($sub)
                                    <x-confirm-form :action="route('tenants.invoices.store', $uuid)" title="Emitir fatura" message="No valor do plano atual." button="Emitir fatura" confirm="Emitir">
                                        <label for="vencimento" class="field-label">Vencimento</label>
                                        <input id="vencimento" name="vencimento" type="date" required min="{{ now()->toDateString() }}" value="{{ now()->addDays(5)->toDateString() }}" class="field-input">
                                    </x-confirm-form>
                                @endif
                            </div>
                        @endif
                    </div>
                    @error('plano_id') <p class="field-error px-5 pt-3">{{ $message }}</p> @enderror
                    @error('vencimento') <p class="field-error px-5 pt-3">{{ $message }}</p> @enderror
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-zinc-100">
                            <thead class="bg-zinc-50/60"><tr><th class="table-head">Fatura</th><th class="table-head">Vencimento</th><th class="table-head">Valor</th><th class="table-head">Status</th><th class="table-head"></th></tr></thead>
                            <tbody class="divide-y divide-zinc-100">
                                @forelse ($invoices as $invoice)
                                    @include('invoices._row', ['invoice' => $invoice, 'showTenant' => false])
                                @empty
                                    <x-empty-row colspan="5">Nenhuma fatura emitida.</x-empty-row>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            <section class="card overflow-hidden">
                <div class="border-b border-zinc-100 px-5 py-4">
                    <h2 class="text-sm font-semibold text-zinc-900">Equipe e acessos</h2>
                    <p class="text-xs text-zinc-500">Nome, e-mail e login são alterados pelo dono da barbearia. Daqui dá para desativar e redefinir a senha.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-zinc-100">
                        <thead class="bg-zinc-50/60"><tr><th class="table-head">Usuário</th><th class="table-head">Papel</th><th class="table-head">Último acesso</th><th class="table-head">Status</th><th class="table-head"></th></tr></thead>
                        <tbody class="divide-y divide-zinc-100">
                            @forelse ($users as $u)
                                <tr>
                                    <td class="table-cell font-medium text-zinc-900">{{ $u['nome'] }}</td>
                                    <td class="table-cell">{{ implode(', ', $u['papeis']) ?: '—' }}</td>
                                    <td class="table-cell whitespace-nowrap">{{ $L::date($u['ultimo_acesso']) }}</td>
                                    <td class="table-cell"><x-status kind="user" :value="$u['status']" /></td>
                                    <td class="table-cell text-right whitespace-nowrap">
                                        @if ($me->allows('tenants:escrever'))
                                            <x-confirm-form :action="route('tenants.users.password', [$uuid, $u['id']])" :title="'Redefinir a senha de '.$u['nome'].'?'"
                                                            message="Gera uma senha temporária (mostrada uma vez) e desconecta o usuário." button="Nova senha" confirm="Redefinir" button-class="btn-ghost px-3 py-1.5" />
                                            @if ($u['status'] === 'active')
                                                <x-confirm-form :action="route('tenants.users.status', [$uuid, $u['id']])" tone="danger" :title="'Desativar '.$u['nome'].'?'"
                                                                message="O usuário perde o acesso e é desconectado." button="Desativar" button-class="btn-ghost px-3 py-1.5 text-rose-700">
                                                    <input type="hidden" name="ativo" value="0">
                                                </x-confirm-form>
                                            @else
                                                <x-confirm-form :action="route('tenants.users.status', [$uuid, $u['id']])" :title="'Reativar '.$u['nome'].'?'" button="Reativar" button-class="btn-ghost px-3 py-1.5">
                                                    <input type="hidden" name="ativo" value="1">
                                                </x-confirm-form>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <x-empty-row colspan="5">Nenhum usuário.</x-empty-row>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Exceções que valem só para esta barbearia, por cima do plano --}}
            <section class="card p-5" x-data>
                <h2 class="text-sm font-semibold text-zinc-900">Limites e funcionalidades desta barbearia</h2>
                <p class="text-xs text-zinc-500">Em branco = segue o plano. Uma exceção vale só aqui, mesmo se o plano mudar.</p>
                <div class="mt-5 grid gap-6 lg:grid-cols-2">
                    <form method="POST" action="{{ route('tenants.limits', $uuid) }}" class="space-y-3">
                        @csrf @method('PUT')
                        <table class="w-full text-sm">
                            <thead><tr class="text-left text-xs text-zinc-500"><th class="pb-2">Limite</th><th class="pb-2">Uso</th><th class="pb-2">Exceção</th><th class="pb-2">Ilimitado</th></tr></thead>
                            <tbody>
                                @foreach ($limitLabels as $key => $label)
                                    @php $u = $tenant['uso'][$key]; $ov = $tenant['excecoes']['limites'] ?? []; $has = array_key_exists($key, $ov); @endphp
                                    <tr>
                                        <td class="py-1.5 text-zinc-700">{{ $label }}</td>
                                        <td class="py-1.5 tabular-nums text-zinc-500">{{ $u['uso'] }} / {{ $L::limit($u['limite']) }}</td>
                                        <td class="py-1.5"><input type="number" min="0" name="limites[{{ $key }}][valor]" value="{{ $has && $ov[$key] !== null ? $ov[$key] : '' }}" class="field-input w-24 py-1.5" @disabled(! $me->allows('tenants:escrever')) placeholder="plano"></td>
                                        <td class="py-1.5"><input type="checkbox" name="limites[{{ $key }}][ilimitado]" value="1" @checked($has && $ov[$key] === null) @disabled(! $me->allows('tenants:escrever'))></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @error('limites') <p class="field-error">{{ $message }}</p> @enderror
                        @if ($me->allows('tenants:escrever')) <button type="submit" class="btn-secondary">Salvar limites</button> @endif
                    </form>

                    <form method="POST" action="{{ route('tenants.features', $uuid) }}" class="space-y-3">
                        @csrf @method('PUT')
                        @foreach ($featureLabels as $key => $label)
                            @php $f = $features[$key] ?? ['liberada' => false, 'excecao' => false]; $ovf = $tenant['excecoes']['funcionalidades'] ?? []; $cur = array_key_exists($key, $ovf) ? ($ovf[$key] ? 'on' : 'off') : 'plano'; @endphp
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="text-zinc-700">{{ $label }} <x-badge :tone="$f['liberada'] ? 'emerald' : 'zinc'">{{ $f['liberada'] ? 'liberada' : 'bloqueada' }}</x-badge></span>
                                <select name="funcionalidades[{{ $key }}]" class="field-input w-40 py-1.5" @disabled(! $me->allows('tenants:escrever'))>
                                    <option value="plano" @selected($cur === 'plano')>Segue o plano</option>
                                    <option value="on" @selected($cur === 'on')>Liberar aqui</option>
                                    <option value="off" @selected($cur === 'off')>Bloquear aqui</option>
                                </select>
                            </div>
                        @endforeach
                        @if ($me->allows('tenants:escrever')) <button type="submit" class="btn-secondary">Salvar funcionalidades</button> @endif
                    </form>
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <section class="card p-5">
                <h2 class="text-sm font-semibold text-zinc-900">Dados cadastrais</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-zinc-500">Razão social</dt><dd class="text-zinc-900">{{ $tenant['razao_social'] ?: '—' }}</dd></div>
                    <div><dt class="text-zinc-500">Fuso horário</dt><dd class="text-zinc-900">{{ $tenant['fuso_horario'] }}</dd></div>
                    <div><dt class="text-zinc-500">Login da barbearia</dt><dd class="font-mono text-xs text-zinc-700">{{ rtrim(config('novocorte.saas_url'), '/') }}/{{ $tenant['slug'] }}/login</dd></div>
                    <div><dt class="text-zinc-500">Identificador único</dt><dd class="font-mono text-xs text-zinc-700">{{ $uuid }}</dd></div>
                    <div class="flex items-center gap-2"><dt class="text-zinc-500">Cor</dt><dd class="size-4 rounded" style="background: {{ preg_match('/^#[0-9A-Fa-f]{6}$/', $tenant['cor']) ? $tenant['cor'] : '#4f46e5' }}"></dd></div>
                </dl>
                @if ($me->allows('tenants:contato'))
                    <p class="mt-4 text-xs text-zinc-400">E-mail, telefone e documento: botão "Ver contato" (fica registrado).</p>
                @endif
            </section>

            {{-- Agendamento online (só aparece se o SaaS já manda o bloco) --}}
            @if (is_array($tenant['catalogo'] ?? null))
                @php
                    $cat = $tenant['catalogo'];
                    $catLink = is_string($cat['link'] ?? null) && preg_match('#^https?://#i', $cat['link']) ? $cat['link'] : null;
                    $catReason = match (true) {
                        ! ($st['acesso_liberado'] ?? true) => 'A barbearia está sem acesso (bloqueada ou suspensa).',
                        ! ($cat['recurso_liberado'] ?? false) => 'O recurso não está liberado no plano nem por exceção.',
                        empty($cat['identificador']) => 'O dono ainda não escolheu o endereço do link.',
                        ! ($cat['ligado'] ?? false) => 'O dono deixou o link desligado.',
                        default => null,
                    };
                    $onAir = ($cat['no_ar'] ?? false) && $catReason === null;
                @endphp
                <section class="card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-sm font-semibold text-zinc-900">Link de agendamento</h2>
                        <x-badge :tone="$onAir ? 'emerald' : 'zinc'">{{ $onAir ? 'No ar' : 'Fora do ar' }}</x-badge>
                    </div>
                    @if (! $onAir)
                        <p class="mt-2 text-sm text-zinc-600">{{ $catReason ?? 'O link não está respondendo para clientes.' }}</p>
                        @if (! ($cat['recurso_liberado'] ?? false))
                            <p class="mt-1 text-xs text-zinc-400">Contratado à parte? Libere "Agendamento online" em "Limites e funcionalidades" e deixe Clientes como ilimitado.</p>
                        @endif
                    @endif
                    <dl class="mt-4 space-y-3 text-sm">
                        @if ($catLink)
                            <div>
                                <dt class="text-zinc-500">Endereço</dt>
                                <dd class="break-all font-mono text-xs"><a href="{{ $catLink }}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:text-indigo-700">{{ $catLink }}</a></dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-zinc-500">Agendamentos pelo link este mês</dt>
                            <dd class="text-lg font-semibold tabular-nums text-zinc-900">{{ (int) ($cat['agendamentos_online_mes'] ?? 0) }}</dd>
                        </div>
                    </dl>
                </section>
            @endif

            @if ($metrics)
                <section class="card p-5">
                    <h2 class="text-sm font-semibold text-zinc-900">Este mês</h2>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                        <div><dt class="text-zinc-500">Agendamentos</dt><dd class="text-lg font-semibold tabular-nums">{{ $metrics['agendamentos_no_mes']['total'] }}</dd></div>
                        <div><dt class="text-zinc-500">Concluídos</dt><dd class="text-lg font-semibold tabular-nums">{{ $metrics['agendamentos_no_mes']['concluidos'] }}</dd></div>
                        <div><dt class="text-zinc-500">Cancelados</dt><dd class="text-lg font-semibold tabular-nums">{{ $metrics['agendamentos_no_mes']['cancelados'] }}</dd></div>
                        <div><dt class="text-zinc-500">Ausências</dt><dd class="text-lg font-semibold tabular-nums">{{ $metrics['agendamentos_no_mes']['ausencias'] }}</dd></div>
                    </dl>
                    <p class="mt-3 text-xs text-zinc-400">Último acesso de alguém da barbearia: {{ $L::date($metrics['ultimo_acesso']) }}</p>
                </section>
            @endif

            @if ($me->allows('auditoria:ler'))
                <section class="card p-5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-zinc-900">Histórico</h2>
                        <a href="{{ route('audit.index', ['barbearia' => $uuid]) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Ver tudo</a>
                    </div>
                    <ol class="mt-4 space-y-4">
                        @forelse ($history as $log)
                            <li class="text-sm">
                                <p class="text-zinc-900">{{ $log['acao_rotulo'] }}</p>
                                <p class="text-xs text-zinc-500">{{ $L::date($log['quando']) }} · {{ $log['quem'] }}</p>
                            </li>
                        @empty
                            <li class="text-sm text-zinc-500">Sem registros.</li>
                        @endforelse
                    </ol>
                </section>
            @endif
        </div>
    </div>
</x-layouts.admin>
