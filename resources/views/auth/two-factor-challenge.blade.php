<x-layouts.guest title="Verificação">
    <div x-data="{ recovery: {{ $errors->has('recovery_code') ? 'true' : 'false' }} }">
        <h1 class="text-2xl font-semibold tracking-tight">Código do autenticador</h1>
        <p class="mt-1 text-sm text-zinc-500" x-show="!recovery">Abra o app autenticador no celular e digite o código de 6 dígitos do {{ config('app.name') }}.</p>
        <p class="mt-1 text-sm text-zinc-500" x-cloak x-show="recovery">Digite um dos códigos de recuperação que você guardou. Ele vale uma vez só.</p>

        <form method="POST" action="{{ route('two-factor.verify') }}" class="mt-8 space-y-5">
            @csrf
            <div x-show="!recovery">
                <label for="code" class="field-label">Código</label>
                <input id="code" name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" autofocus class="field-input text-center font-mono text-xl tracking-[0.4em]">
            </div>
            <div x-cloak x-show="recovery">
                <label for="recovery_code" class="field-label">Código de recuperação</label>
                <input id="recovery_code" name="recovery_code" autocomplete="off" class="field-input font-mono" placeholder="xxxxx-xxxxx">
            </div>
            @error('code') <p class="field-error">{{ $message }}</p> @enderror
            <button type="submit" class="btn-primary w-full">Entrar</button>
        </form>

        <button type="button" class="mt-4 text-sm font-medium text-indigo-600 hover:text-indigo-700" @click="recovery = !recovery">
            <span x-show="!recovery">Perdi o celular: usar código de recuperação</span>
            <span x-cloak x-show="recovery">Usar o código do autenticador</span>
        </button>
        <p class="mt-6 text-sm"><a href="{{ route('login') }}" class="text-zinc-500 hover:text-zinc-700">← Voltar</a></p>
    </div>
</x-layouts.guest>
