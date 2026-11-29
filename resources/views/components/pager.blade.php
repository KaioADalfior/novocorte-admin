{{-- Paginação das listas que vêm da API: {"pagina": {"atual", "ultima", "total"}} --}}
@props(['pagina'])
@if (($pagina['ultima'] ?? 1) > 1)
    @php $atual = (int) $pagina['atual']; $ultima = (int) $pagina['ultima']; @endphp
    <nav class="mt-4 flex items-center justify-between text-sm text-zinc-600" aria-label="Paginação">
        <span>Página {{ $atual }} de {{ $ultima }} · {{ $pagina['total'] }} registro(s)</span>
        <div class="flex gap-2">
            @if ($atual > 1)
                <a class="btn-secondary px-3 py-1.5" href="{{ request()->fullUrlWithQuery(['page' => $atual - 1]) }}">← Anterior</a>
            @endif
            @if ($atual < $ultima)
                <a class="btn-secondary px-3 py-1.5" href="{{ request()->fullUrlWithQuery(['page' => $atual + 1]) }}">Próxima →</a>
            @endif
        </div>
    </nav>
@endif
