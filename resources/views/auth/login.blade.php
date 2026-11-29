<x-layouts.guest title="Entrar">
    <h1 class="text-2xl font-semibold tracking-tight">Entrar no painel</h1>
    <p class="mt-1 text-sm text-zinc-500">Depois da senha, o código do seu app autenticador.</p>

    <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <label for="email" class="field-label">E-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="field-input" maxlength="191">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="field-label">Senha</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="field-input">
        </div>
        <button type="submit" class="btn-primary w-full">Continuar</button>
    </form>
</x-layouts.guest>
