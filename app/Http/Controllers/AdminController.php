<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Support\AdminAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Administradores do painel (só o dono da plataforma). Ficam só no banco do painel. */
class AdminController extends Controller
{
    public function index(): View
    {
        return view('admins.index', ['admins' => Admin::query()->orderByDesc('is_active')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admins.form', ['admin' => new Admin(['role' => 'leitura', 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:191', Rule::unique('admins', 'email')],
            'role' => ['required', Rule::in(array_keys(Admin::roles()))],
        ]);

        $password = Str::password(16, symbols: false);
        $admin = new Admin($data + ['is_active' => true]);
        $admin->password = $password;
        $admin->must_change_password = true;
        $admin->save();

        AdminAudit::log('admin.created', $admin->email, ['role' => $admin->role]);

        return redirect()->route('admins.index')
            ->with('success', "{$admin->name} criado. Ele configura o autenticador no primeiro acesso.")
            ->with('temporary_password', ['who' => $admin->email, 'password' => $password]);
    }

    public function edit(Admin $admin): View
    {
        return view('admins.form', compact('admin'));
    }

    public function update(Request $request, Admin $admin): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:191', Rule::unique('admins', 'email')->ignore($admin)],
            'role' => ['required', Rule::in(array_keys(Admin::roles()))],
            'is_active' => ['boolean'],
        ]);
        $active = $request->boolean('is_active');
        $self = $request->user()->is($admin);

        if ($self && (! $active || $data['role'] !== 'plataforma')) {
            return back()->with('error', 'Você não pode desativar a própria conta nem tirar o seu perfil de dono.');
        }
        if ($admin->isOwner() && ($data['role'] !== 'plataforma' || ! $active) && $this->activeOwners() <= 1) {
            return back()->with('error', 'Precisa ficar pelo menos um dono da plataforma ativo.');
        }

        $admin->fill(['name' => $data['name'], 'email' => $data['email'], 'role' => $data['role'], 'is_active' => $active]);
        $changed = array_keys($admin->getDirty());
        $admin->save();
        AdminAudit::log('admin.updated', $admin->email, ['fields' => $changed]);

        return redirect()->route('admins.index')->with('success', 'Administrador atualizado.');
    }

    public function resetPassword(Request $request, Admin $admin): RedirectResponse
    {
        $password = Str::password(16, symbols: false);
        $admin->forceFill(['password' => $password, 'must_change_password' => true])->save();
        AdminAudit::log('admin.password_reset', $admin->email);

        return back()->with('success', 'Senha redefinida.')->with('temporary_password', ['who' => $admin->email, 'password' => $password]);
    }

    /** Celular perdido: no próximo login ele configura o autenticador de novo. */
    public function resetTwoFactor(Request $request, Admin $admin): RedirectResponse
    {
        if ($request->user()->is($admin)) {
            return back()->with('error', 'Para trocar o seu próprio autenticador, peça a outro dono da plataforma.');
        }

        $admin->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null])->save();
        AdminAudit::log('admin.two_factor_reset', $admin->email);

        return back()->with('success', "Autenticador de {$admin->name} zerado. Ele configura um novo no próximo login.");
    }

    private function activeOwners(): int
    {
        return Admin::query()->where('role', 'plataforma')->where('is_active', true)->count();
    }
}
