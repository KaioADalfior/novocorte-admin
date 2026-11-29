@php $editing = $admin->exists; @endphp
<x-layouts.admin :title="$editing ? 'Editar administrador' : 'Novo administrador'">
    <div class="mb-2 text-sm"><a href="{{ route('admins.index') }}" class="text-zinc-500 hover:text-zinc-700">← Administradores</a></div>
    <x-page-header :title="$editing ? $admin->name : 'Novo administrador'" :subtitle="$editing ? null : 'Uma senha temporária é gerada e mostrada uma vez. No primeiro acesso ele troca a senha e configura o autenticador.'">
        @if ($editing)
            <x-slot:actions>
                <x-confirm-form :action="route('admins.password', $admin)" title="Gerar senha temporária?" message="A senha atual deixa de valer; ele troca no próximo acesso." button="Redefinir senha" confirm="Gerar" />
                @unless (auth()->user()->is($admin))
                    <x-confirm-form :action="route('admins.two-factor', $admin)" tone="danger" title="Zerar o autenticador?" message="Use se ele perdeu o celular. No próximo login ele configura um novo." button="Zerar autenticador" confirm="Zerar" />
                @endunless
            </x-slot:actions>
        @endif
    </x-page-header>

    <form method="POST" action="{{ $editing ? route('admins.update', $admin) : route('admins.store') }}" class="card max-w-2xl space-y-5 p-6">
        @csrf @if ($editing) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="name" label="Nome" :value="$admin->name" required maxlength="100" />
            <x-field name="email" label="E-mail (login)" type="email" :value="$admin->email" required maxlength="191" />
            <div>
                <label for="role" class="field-label">Perfil</label>
                <select id="role" name="role" class="field-input">
                    @foreach (\App\Models\Admin::roles() as $value => $role)
                        <option value="{{ $value }}" @selected(old('role', $admin->role) === $value)>{{ $role['label'] }}</option>
                    @endforeach
                </select>
                @error('role') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            @if ($editing)
                <label class="flex items-center gap-2 self-end pb-2 text-sm text-zinc-700">
                    <input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $admin->is_active))> Ativo
                </label>
            @endif
        </div>
        <div class="flex justify-end gap-2">
            <a href="{{ route('admins.index') }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">{{ $editing ? 'Salvar' : 'Criar' }}</button>
        </div>
    </form>
</x-layouts.admin>
