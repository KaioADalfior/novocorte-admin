<x-layouts.admin title="Minha conta">
    <x-page-header title="Minha conta" :subtitle="$admin->email.' · '.$admin->roleLabel()" />

    <div class="grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('account.password') }}" class="card space-y-5 p-6">
            @csrf @method('PUT')
            <h2 class="text-sm font-semibold text-zinc-900">Trocar senha</h2>
            @if ($admin->must_change_password)
                <p class="rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-800">Você está com uma senha temporária. Defina a sua para continuar.</p>
            @endif
            <x-field name="current_password" label="Senha atual" type="password" required autocomplete="current-password" />
            <x-field name="password" label="Nova senha" type="password" required autocomplete="new-password" hint="Mínimo de 10 caracteres, com letras e números." />
            <x-field name="password_confirmation" label="Repita a nova senha" type="password" required autocomplete="new-password" />
            <div class="flex justify-end"><button type="submit" class="btn-primary">Salvar senha</button></div>
        </form>

        <form method="POST" action="{{ route('account.recovery-codes') }}" class="card space-y-5 p-6">
            @csrf
            <h2 class="text-sm font-semibold text-zinc-900">Códigos de recuperação</h2>
            <p class="text-sm text-zinc-600">Restam <strong>{{ $recoveryLeft }}</strong> de 8. Gerar novos invalida os antigos.</p>
            <x-field name="code" label="Código atual do autenticador" inputmode="numeric" maxlength="7" autocomplete="one-time-code" required />
            <div class="flex justify-end"><button type="submit" class="btn-secondary">Gerar novos códigos</button></div>
        </form>
    </div>
</x-layouts.admin>
