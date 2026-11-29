@php $editing = isset($plan['id']); $limits = \App\Http\Controllers\Saas\PlanController::LIMITS; $features = \App\Http\Controllers\Saas\PlanController::FEATURES; @endphp
<x-layouts.admin :title="$editing ? 'Editar plano' : 'Novo plano'">
    <div class="mb-2 text-sm"><a href="{{ route('plans.index') }}" class="text-zinc-500 hover:text-zinc-700">← Planos</a></div>
    <x-page-header :title="$editing ? 'Editar '.$plan['nome'] : 'Novo plano'" subtitle="Limites em branco = ilimitado." />

    <form method="POST" action="{{ $editing ? route('plans.update', $plan['id']) : route('plans.store') }}" class="card space-y-6 p-6">
        @csrf @if ($editing) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="nome" label="Nome" :value="$plan['nome'] ?? ''" required maxlength="80" />
            <x-field name="slug" label="Identificador" :value="$plan['slug'] ?? ''" required maxlength="80" hint="Minúsculas, números e hífen." />
            <x-field name="preco" label="Preço (R$)" :value="isset($plan['preco_centavos']) ? number_format($plan['preco_centavos'] / 100, 2, ',', '') : ''" required inputmode="decimal" />
            <div>
                <label for="periodicidade" class="field-label">Periodicidade</label>
                <select id="periodicidade" name="periodicidade" class="field-input">
                    @foreach (\App\Http\Controllers\Saas\PlanController::INTERVALS as $value => $label)
                        <option value="{{ $value }}" @selected(old('periodicidade', $plan['periodicidade'] ?? 'monthly') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <x-field name="dias_teste" label="Dias de teste" type="number" min="0" max="365" :value="$plan['dias_teste'] ?? 14" required />
            <x-field name="ordem" label="Ordem de exibição" type="number" min="0" max="999" :value="$plan['ordem'] ?? 0" />
            <div class="sm:col-span-2">
                <label for="descricao" class="field-label">Descrição</label>
                <textarea id="descricao" name="descricao" rows="2" maxlength="500" class="field-input">{{ old('descricao', $plan['descricao'] ?? '') }}</textarea>
            </div>
        </div>

        <fieldset>
            <legend class="text-sm font-semibold text-zinc-900">Limites</legend>
            <div class="mt-3 grid gap-5 sm:grid-cols-4">
                @foreach ($limits as $key => $label)
                    <x-field :name="'limites['.$key.']'" :label="$label" type="number" min="1" :value="$plan['limites'][$key] ?? ''" placeholder="ilimitado" />
                @endforeach
            </div>
        </fieldset>

        <fieldset>
            <legend class="text-sm font-semibold text-zinc-900">Funcionalidades</legend>
            <div class="mt-3 flex flex-wrap gap-4">
                @foreach ($features as $key => $label)
                    <label class="flex items-center gap-2 text-sm text-zinc-700">
                        <input type="checkbox" name="funcionalidades[]" value="{{ $key }}" @checked(in_array($key, old('funcionalidades', array_keys(array_filter($plan['funcionalidades'] ?? []))), true))> {{ $label }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="flex flex-wrap gap-6">
            <label class="flex items-center gap-2 text-sm text-zinc-700"><input type="hidden" name="ativo" value="0"><input type="checkbox" name="ativo" value="1" @checked(old('ativo', $plan['ativo'] ?? true))> Ativo (pode ser contratado)</label>
            <label class="flex items-center gap-2 text-sm text-zinc-700"><input type="hidden" name="publico" value="0"><input type="checkbox" name="publico" value="1" @checked(old('publico', $plan['publico'] ?? true))> Público</label>
        </div>

        <div class="flex justify-end gap-2">
            <a href="{{ route('plans.index') }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">{{ $editing ? 'Salvar' : 'Criar plano' }}</button>
        </div>
    </form>
</x-layouts.admin>
