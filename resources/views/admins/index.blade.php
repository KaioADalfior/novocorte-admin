<x-layouts.admin title="Administradores">
    <x-page-header title="Administradores" subtitle="Quem entra neste painel. Ficam só no banco do painel; o SaaS não os conhece.">
        <x-slot:actions><a href="{{ route('admins.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Novo administrador</a></x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-100">
                <thead class="bg-zinc-50/60"><tr><th class="table-head">Nome</th><th class="table-head">Perfil</th><th class="table-head">Autenticador</th><th class="table-head">Último acesso</th><th class="table-head">Status</th><th class="table-head"></th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach ($admins as $a)
                        <tr>
                            <td class="table-cell"><span class="font-medium text-zinc-900">{{ $a->name }}</span><span class="block text-xs text-zinc-400">{{ $a->email }}</span></td>
                            <td class="table-cell">{{ $a->roleLabel() }}</td>
                            <td class="table-cell"><x-badge :tone="$a->hasTwoFactor() ? 'emerald' : 'amber'">{{ $a->hasTwoFactor() ? 'Configurado' : 'Pendente' }}</x-badge></td>
                            <td class="table-cell whitespace-nowrap">{{ $a->last_login_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="table-cell"><x-badge :tone="$a->is_active ? 'emerald' : 'zinc'">{{ $a->is_active ? 'Ativo' : 'Inativo' }}</x-badge></td>
                            <td class="table-cell text-right whitespace-nowrap"><a href="{{ route('admins.edit', $a) }}" class="btn-ghost px-3 py-1.5">Editar</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6 card p-5 text-sm text-zinc-600">
        <h2 class="font-semibold text-zinc-900">O que cada perfil faz</h2>
        <ul class="mt-3 space-y-1.5">
            <li><strong>Suporte (leitura):</strong> vê barbearias, planos, faturas, métricas, auditoria e configurações. Não altera nada.</li>
            <li><strong>Operação:</strong> leitura + cadastra e edita barbearias, bloqueia/suspende, vê contatos, desbloqueia logins, cuida dos usuários.</li>
            <li><strong>Financeiro:</strong> leitura + troca plano, emite, baixa e cancela faturas.</li>
            <li><strong>Dono da plataforma:</strong> tudo, inclusive planos, versões, configurações, administradores e a auditoria do painel.</li>
        </ul>
    </div>
</x-layouts.admin>
