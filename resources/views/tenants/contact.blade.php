<x-layouts.admin :title="'Contato · '.$tenant['nome']">
    <div class="mb-2 text-sm"><a href="{{ route('tenants.show', $tenant['uuid']) }}" class="text-zinc-500 hover:text-zinc-700">← {{ $tenant['nome'] }}</a></div>
    <x-page-header title="Contato" subtitle="Dado pessoal (LGPD): esta consulta ficou registrada na auditoria do painel e do SaaS." />
    <div class="grid gap-6 md:grid-cols-2">
        <section class="card p-5">
            <h2 class="text-sm font-semibold text-zinc-900">Barbearia</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="text-zinc-500">E-mail</dt><dd class="text-zinc-900">{{ $contact['barbearia']['email'] ?: '—' }}</dd></div>
                <div><dt class="text-zinc-500">Telefone</dt><dd class="text-zinc-900">{{ $contact['barbearia']['telefone'] ?: '—' }}</dd></div>
                <div><dt class="text-zinc-500">Documento</dt><dd class="text-zinc-900">{{ $contact['barbearia']['documento'] ?: '—' }}</dd></div>
            </dl>
        </section>
        <section class="card p-5">
            <h2 class="text-sm font-semibold text-zinc-900">Proprietário</h2>
            @if ($contact['dono'])
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-zinc-500">Nome</dt><dd class="text-zinc-900">{{ $contact['dono']['nome'] }}</dd></div>
                    <div><dt class="text-zinc-500">E-mail</dt><dd class="text-zinc-900">{{ $contact['dono']['email'] }}</dd></div>
                    <div><dt class="text-zinc-500">Telefone</dt><dd class="text-zinc-900">{{ $contact['dono']['telefone'] ?: '—' }}</dd></div>
                </dl>
            @else
                <p class="mt-4 text-sm text-zinc-500">Sem proprietário cadastrado.</p>
            @endif
        </section>
    </div>
</x-layouts.admin>
