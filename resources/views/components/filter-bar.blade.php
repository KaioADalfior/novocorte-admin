<form method="GET" {{ $attributes->merge(['class' => 'mb-4 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end']) }}>
    {{ $slot }}
    <div class="flex gap-2">
        <button type="submit" class="btn-secondary">Filtrar</button>
        @if (request()->query())
            <a href="{{ url()->current() }}" class="btn-ghost">Limpar</a>
        @endif
    </div>
</form>
