{{-- Senha temporária ou códigos de recuperação: aparecem UMA vez (flash) e nunca ficam salvos no painel. --}}
@if ($temp = session('temporary_password'))
    <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" x-data="copyText(@js($temp['password']))">
        <p class="font-semibold">Senha temporária de {{ $temp['who'] }} (aparece só agora):</p>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <span class="font-mono text-base select-all">{{ $temp['password'] }}</span>
            <button type="button" class="btn-secondary px-3 py-1.5 text-xs" @click="copy"><span x-show="!copied">Copiar</span><span x-cloak x-show="copied">Copiada</span></button>
        </div>
        @isset($temp['login']) <p class="mt-2 text-xs">Endereço de login: <span class="font-mono">{{ $temp['login'] }}</span></p> @endisset
        <p class="mt-2 text-xs">Passe por um canal seguro e peça para trocar no primeiro acesso.</p>
    </div>
@endif
@if ($codes = session('recovery_codes'))
    <div class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-950" x-data="copyText(@js(implode("\n", $codes)))">
        <p class="font-semibold">Seus códigos de recuperação (aparecem só agora)</p>
        <p class="mt-1 text-xs">Use um deles se perder o celular. Cada código vale uma vez. Guarde num gerenciador de senhas ou papel em lugar seguro.</p>
        <ul class="mt-3 grid grid-cols-2 gap-2 font-mono sm:grid-cols-4">
            @foreach ($codes as $code) <li class="rounded-lg bg-white px-3 py-1.5 text-center select-all">{{ $code }}</li> @endforeach
        </ul>
        <button type="button" class="btn-secondary mt-3 px-3 py-1.5 text-xs" @click="copy"><span x-show="!copied">Copiar todos</span><span x-cloak x-show="copied">Copiados</span></button>
    </div>
@endif
