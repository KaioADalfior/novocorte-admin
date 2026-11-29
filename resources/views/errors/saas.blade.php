<x-layouts.base title="SaaS indisponível">
    <div class="grid min-h-full place-items-center px-6">
        <div class="max-w-lg text-center">
            <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-amber-50 text-amber-600"><x-icon name="alert" class="size-6" /></span>
            <h1 class="mt-5 text-xl font-semibold text-zinc-900">Não deu para falar com o SaaS</h1>
            <p class="mt-2 text-sm text-zinc-600">{{ $message }}</p>
            <p class="mt-2 text-xs text-zinc-400">Nenhum dado foi alterado. O painel continua funcionando; tente de novo quando o SaaS voltar.</p>
            <div class="mt-6 flex justify-center gap-2">
                <a href="{{ url()->current() }}" class="btn-primary">Tentar de novo</a>
                @auth <a href="{{ route('account.edit') }}" class="btn-secondary">Minha conta</a> @endauth
            </div>
        </div>
    </div>
</x-layouts.base>
