<?php

namespace App\Http\Controllers;

use App\Security\TwoFactor;
use App\Support\AdminAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Minha conta: trocar a senha e gerar novos códigos de recuperação. */
class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.edit', [
            'admin' => $request->user(),
            'recoveryLeft' => count((array) $request->user()->two_factor_recovery_codes),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::defaults(), 'different:current_password'],
        ]);
        $admin = $request->user();

        if (! Hash::check($data['current_password'], $admin->password)) {
            throw ValidationException::withMessages(['current_password' => 'Senha atual incorreta.']);
        }

        $admin->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        $request->session()->regenerate();
        AdminAudit::log('password.changed');

        return redirect()->route('dashboard')->with('success', 'Senha alterada.');
    }

    public function regenerateRecoveryCodes(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        if (! $twoFactor->verifyCode($request->user(), $data['code'])) {
            throw ValidationException::withMessages(['code' => 'Código do autenticador inválido.']);
        }

        $codes = $twoFactor->regenerateRecoveryCodes($request->user());
        AdminAudit::log('two_factor.recovery_regenerated');

        return back()->with('recovery_codes', $codes)->with('success', 'Códigos novos gerados. Os antigos não valem mais.');
    }
}
