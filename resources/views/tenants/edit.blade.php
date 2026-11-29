<x-layouts.admin :title="'Editar '.$tenant['nome']">
    <div class="mb-2 text-sm"><a href="{{ route('tenants.show', $tenant['uuid']) }}" class="text-zinc-500 hover:text-zinc-700">← {{ $tenant['nome'] }}</a></div>
    <x-page-header title="Editar barbearia" />

    <form method="POST" action="{{ route('tenants.update', $tenant['uuid']) }}" class="card space-y-5 p-6">
        @csrf @method('PUT')
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="nome" label="Nome" :value="$tenant['nome']" required maxlength="120" />
            <x-field name="slug" label="Identificador (endereço)" :value="$tenant['slug']" required maxlength="63"
                     hint="Mudar o identificador muda o endereço de login da barbearia." />
            <x-field name="razao_social" label="Razão social" :value="$tenant['razao_social']" maxlength="160" />
            @if ($contact)
                <x-field name="documento" label="CNPJ ou CPF" :value="$contact['documento']" maxlength="20" />
                <x-field name="email" label="E-mail da barbearia" type="email" :value="$contact['email']" maxlength="191" />
                <x-field name="telefone" label="Telefone" :value="$contact['telefone']" maxlength="20" />
            @else
                <p class="text-xs text-zinc-500 sm:col-span-2">Documento, e-mail e telefone só aparecem para quem tem acesso a contatos.</p>
            @endif
            @include('tenants._timezones', ['selected' => $tenant['fuso_horario']])
            <div>
                <label for="cor" class="field-label">Cor da marca</label>
                <input id="cor" name="cor" type="color" value="{{ old('cor', $tenant['cor']) }}" class="h-10 w-20 rounded-lg border border-zinc-200">
                @error('cor') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>
        <div class="flex justify-end gap-2">
            <a href="{{ route('tenants.show', $tenant['uuid']) }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">Salvar</button>
        </div>
    </form>
</x-layouts.admin>
