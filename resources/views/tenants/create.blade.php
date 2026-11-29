<x-layouts.admin title="Nova barbearia">
    <div class="mb-2 text-sm"><a href="{{ route('tenants.index') }}" class="text-zinc-500 hover:text-zinc-700">← Barbearias</a></div>
    <x-page-header title="Nova barbearia" subtitle="Cria a barbearia, o proprietário e o período de teste do plano." />

    <form method="POST" action="{{ route('tenants.store') }}" class="space-y-6">
        @csrf
        {{-- Clicar duas vezes (ou a rede repetir o envio) não cria duas barbearias. --}}
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

        <section class="card p-6">
            <h2 class="text-sm font-semibold text-zinc-900">Barbearia</h2>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <x-field name="nome" label="Nome" required maxlength="120" />
                <x-field name="slug" label="Identificador (endereço)" hint="Ex.: barbearia-do-ze → /barbearia-do-ze/login. Vazio = gerado pelo nome." maxlength="63" />
                <x-field name="razao_social" label="Razão social" maxlength="160" />
                <x-field name="documento" label="CNPJ ou CPF" maxlength="20" />
                <x-field name="email" label="E-mail da barbearia" type="email" maxlength="191" />
                <x-field name="telefone" label="Telefone" maxlength="20" />
                @include('tenants._timezones', ['selected' => 'America/Sao_Paulo'])
                <div>
                    <label for="cor" class="field-label">Cor da marca</label>
                    <input id="cor" name="cor" type="color" value="{{ old('cor', '#4f46e5') }}" class="h-10 w-20 rounded-lg border border-zinc-200">
                    @error('cor') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="plano_id" class="field-label">Plano <span class="text-rose-500">*</span></label>
                    <select id="plano_id" name="plano_id" class="field-input" required>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan['id'] }}" @selected((string) old('plano_id') === (string) $plan['id'])>{{ $plan['nome'] }} — {{ \App\Support\Labels::money($plan['preco_centavos']) }} · {{ $plan['dias_teste'] }} dias de teste</option>
                        @endforeach
                    </select>
                    @error('plano_id') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <section class="card p-6">
            <h2 class="text-sm font-semibold text-zinc-900">Proprietário</h2>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <x-field name="dono_nome" label="Nome" required maxlength="100" />
                <x-field name="dono_email" label="E-mail (login)" type="email" required maxlength="191" />
                <x-field name="dono_telefone" label="Telefone" maxlength="20" />
                <x-field name="dono_senha" label="Senha inicial" type="password" hint="Vazio = o sistema gera uma e mostra uma única vez." autocomplete="new-password" />
            </div>
        </section>

        <div class="flex justify-end gap-2">
            <a href="{{ route('tenants.index') }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">Cadastrar barbearia</button>
        </div>
    </form>
</x-layouts.admin>
