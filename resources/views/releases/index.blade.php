@php $me = auth()->user(); $L = \App\Support\Labels::class; @endphp
<x-layouts.admin title="Versões">
    <x-page-header title="Versões" subtitle="Novidades exibidas às barbearias." />

    <div class="grid gap-6 xl:grid-cols-3">
        @if ($me->allows('versoes:escrever'))
            <form method="POST" action="{{ route('releases.store') }}" class="card space-y-4 p-5">
                @csrf
                <h2 class="text-sm font-semibold text-zinc-900">Registrar versão</h2>
                <x-field name="versao" label="Versão" :hint="'Vazio = '.$proxima_versao" placeholder="{{ $proxima_versao }}" maxlength="30" />
                <div>
                    <label for="descricao" class="field-label">O que mudou <span class="text-rose-500">*</span></label>
                    <textarea id="descricao" name="descricao" rows="4" maxlength="2000" required class="field-input">{{ old('descricao') }}</textarea>
                    @error('descricao') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <x-field name="data" label="Data" type="date" :value="now()->toDateString()" required />
                    <x-field name="hora" label="Hora" type="time" :value="now()->format('H:i')" required />
                </div>
                <button type="submit" class="btn-primary w-full">Registrar</button>
            </form>
        @endif

        <div class="card overflow-hidden xl:col-span-2">
            <table class="min-w-full divide-y divide-zinc-100">
                <thead class="bg-zinc-50/60"><tr><th class="table-head">Versão</th><th class="table-head">Descrição</th><th class="table-head">Publicada</th><th class="table-head"></th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($dados as $n)
                        <tr class="align-top">
                            <td class="table-cell font-mono text-xs">{{ $n['versao'] }}</td>
                            <td class="table-cell whitespace-pre-line text-zinc-700">{{ $n['descricao'] }}</td>
                            <td class="table-cell whitespace-nowrap">{{ $L::date($n['publicada_em']) }}</td>
                            <td class="table-cell text-right">
                                @if ($me->allows('versoes:escrever'))
                                    <x-confirm-form :action="route('releases.destroy', $n['id'])" method="DELETE" tone="danger" :title="'Remover a versão '.$n['versao'].'?'" button="Remover" button-class="btn-ghost px-3 py-1.5 text-rose-700" />
                                @endif
                            </td>
                        </tr>
                    @empty
                        <x-empty-row colspan="4">Nenhuma versão registrada.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <x-pager :pagina="$pagina" />
</x-layouts.admin>
