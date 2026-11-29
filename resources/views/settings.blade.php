@php $can = auth()->user()->allows('config:escrever'); @endphp
<x-layouts.admin title="Configurações">
    <x-page-header title="Configurações da plataforma" subtitle="Valem para o SaaS inteiro." />
    <form method="POST" action="{{ route('settings.update') }}" class="card max-w-2xl space-y-5 p-6">
        @csrf @method('PUT')
        <fieldset @disabled(! $can) class="space-y-5">
            <x-field name="nome_plataforma" label="Nome da plataforma" :value="$settings['nome_plataforma']" required maxlength="80" />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="email_suporte" label="E-mail de suporte" type="email" :value="$settings['email_suporte']" maxlength="191" />
                <x-field name="telefone_suporte" label="WhatsApp de suporte" :value="$settings['telefone_suporte']" maxlength="20" />
                <x-field name="dias_teste" label="Dias de teste grátis (padrão)" type="number" min="0" max="365" :value="$settings['dias_teste']" required />
                <x-field name="dias_tolerancia" label="Dias de carência antes de suspender" type="number" min="0" max="90" :value="$settings['dias_tolerancia']" required />
            </div>
        </fieldset>
        @if ($can)
            <div class="flex justify-end"><button type="submit" class="btn-primary">Salvar</button></div>
        @else
            <p class="text-xs text-zinc-500">Seu perfil só pode consultar.</p>
        @endif
    </form>
</x-layouts.admin>
