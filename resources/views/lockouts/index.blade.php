@php $me = auth()->user(); $L = \App\Support\Labels::class; @endphp
<x-layouts.admin title="Logins bloqueados">
    <x-page-header title="Logins bloqueados" subtitle="Bloqueados por excesso de tentativas de senha no SaaS. Login e IP aparecem mascarados.">
        <x-slot:actions>
            @if ($me->allows('seguranca:escrever') && count($ativos))
                <x-confirm-form :action="route('lockouts.destroy-all')" method="DELETE" title="Desbloquear todos?" button="Desbloquear todos" confirm="Desbloquear" />
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <table class="min-w-full divide-y divide-zinc-100">
            <thead class="bg-zinc-50/60"><tr><th class="table-head">Login</th><th class="table-head">IP</th><th class="table-head">Tentativas</th><th class="table-head">Bloqueado até</th><th class="table-head"></th></tr></thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($ativos as $l)
                    <tr>
                        <td class="table-cell font-mono text-xs">{{ $l['login'] }}</td>
                        <td class="table-cell font-mono text-xs">{{ $l['ip'] }}</td>
                        <td class="table-cell tabular-nums">{{ $l['tentativas'] }}</td>
                        <td class="table-cell whitespace-nowrap">{{ $L::date($l['bloqueado_ate']) }}</td>
                        <td class="table-cell text-right">
                            @if ($me->allows('seguranca:escrever'))
                                <x-confirm-form :action="route('lockouts.destroy', $l['id'])" method="DELETE" title="Desbloquear este login?" button="Desbloquear" button-class="btn-ghost px-3 py-1.5" />
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-empty-row colspan="5">Nenhum login bloqueado agora.</x-empty-row>
                @endforelse
            </tbody>
        </table>
    </div>

    @if (count($recentes))
        <h2 class="mt-8 mb-3 text-sm font-semibold text-zinc-900">Desbloqueados recentemente</h2>
        <div class="card overflow-hidden">
            <table class="min-w-full divide-y divide-zinc-100">
                <tbody class="divide-y divide-zinc-100">
                    @foreach ($recentes as $l)
                        <tr><td class="table-cell font-mono text-xs">{{ $l['login'] }}</td><td class="table-cell font-mono text-xs">{{ $l['ip'] }}</td><td class="table-cell text-zinc-500">liberado em {{ $L::date($l['liberado_em']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.admin>
