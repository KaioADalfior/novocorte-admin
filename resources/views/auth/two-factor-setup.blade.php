<x-layouts.guest title="Configurar autenticador">
    <h1 class="text-2xl font-semibold tracking-tight">Configure o app autenticador</h1>
    <p class="mt-1 text-sm text-zinc-500">Obrigatório para todos os administradores. Use Google Authenticator, Microsoft Authenticator, Authy ou o gerenciador de senhas.</p>

    <ol class="mt-6 space-y-5 text-sm text-zinc-700">
        <li>
            <p><strong>1.</strong> No app, toque em <em>adicionar</em> e leia o QR code:</p>
            <div class="mt-3 w-48 rounded-xl border border-zinc-200 bg-white p-2" x-data="totpQr(@js($uri))" x-html="svg" aria-label="QR code do autenticador"></div>
            <p class="mt-3 text-xs text-zinc-500">Sem câmera? Digite a chave: <span class="font-mono text-zinc-800 select-all">{{ $secret }}</span></p>
        </li>
        <li>
            <p><strong>2.</strong> Digite o código de 6 dígitos que apareceu no app:</p>
            <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-3 space-y-4">
                @csrf
                <input name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" required autofocus class="field-input text-center font-mono text-xl tracking-[0.4em]">
                @error('code') <p class="field-error">{{ $message }}</p> @enderror
                <button type="submit" class="btn-primary w-full">Confirmar e entrar</button>
            </form>
        </li>
    </ol>
    <p class="mt-6 text-xs text-zinc-500">Em seguida você verá os códigos de recuperação. Guarde-os: são a única forma de entrar se perder o celular.</p>
</x-layouts.guest>
