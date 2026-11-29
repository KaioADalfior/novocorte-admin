<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Security\Totp;
use App\Security\TwoFactor;
use App\Support\AdminAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login em duas etapas: e-mail e senha → código do autenticador (ou código de
 * recuperação). Só depois do 2FA o administrador fica logado. Quem ainda não
 * tem 2FA é obrigado a configurar antes de entrar.
 */
class LoginController extends Controller
{
    private const PENDING = 'login.pending';

    public function __construct(private readonly TwoFactor $twoFactor)
    {
    }

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:191'],
            'password' => ['required', 'string', 'max:200'],
        ]);
        $key = 'admin-login:'.sha1(mb_strtolower($data['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, (int) config('novocorte.security.login_max_attempts'))) {
            AdminAudit::log('login.locked', mb_strtolower($data['email']));

            throw ValidationException::withMessages(['email' => 'Muitas tentativas. Tente de novo em '.ceil(RateLimiter::availableIn($key) / 60).' min.']);
        }

        $admin = Admin::query()->where('email', mb_strtolower($data['email']))->first();
        // Mesmo tempo de resposta exista ou não o e-mail.
        $ok = Hash::check($data['password'], $admin?->password ?? '$2y$12$'.str_repeat('a', 53));

        if (! $admin || ! $ok || ! $admin->is_active) {
            RateLimiter::hit($key, (int) config('novocorte.security.login_decay_seconds'));
            AdminAudit::log('login.failed', mb_strtolower($data['email']), [], $admin);

            throw ValidationException::withMessages(['email' => 'E-mail ou senha incorretos.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put(self::PENDING, ['id' => $admin->id, 'at' => now()->getTimestamp()]);

        return $admin->hasTwoFactor() ? redirect()->route('two-factor.challenge') : redirect()->route('two-factor.setup');
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        $admin = $this->pending($request);
        if (! $admin) {
            return redirect()->route('login');
        }

        return $admin->hasTwoFactor() ? view('auth.two-factor-challenge') : redirect()->route('two-factor.setup');
    }

    public function verify(Request $request): RedirectResponse
    {
        $admin = $this->pending($request);
        if (! $admin || ! $admin->hasTwoFactor()) {
            return redirect()->route('login');
        }

        $data = $request->validate(['code' => ['nullable', 'string', 'max:20'], 'recovery_code' => ['nullable', 'string', 'max:30']]);
        $key = 'admin-2fa:'.$admin->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->forgetPending($request);

            return redirect()->route('login')->with('error', 'Muitos códigos errados. Entre de novo em alguns minutos.');
        }

        $usedRecovery = false;
        $ok = ! empty($data['code']) && $this->twoFactor->verifyCode($admin, $data['code']);
        if (! $ok && ! empty($data['recovery_code'])) {
            $ok = $usedRecovery = $this->twoFactor->useRecoveryCode($admin, $data['recovery_code']);
        }

        if (! $ok) {
            RateLimiter::hit($key, 600);
            AdminAudit::log('login.two_factor_failed', null, [], $admin);

            throw ValidationException::withMessages(['code' => 'Código inválido ou já usado.']);
        }

        RateLimiter::clear($key);
        if ($usedRecovery) {
            AdminAudit::log('login.recovery_code_used', null, ['restantes' => count((array) $admin->fresh()->two_factor_recovery_codes)], $admin);
        }

        return $this->completeLogin($request, $admin);
    }

    /** Primeiro acesso (ou 2FA zerado): mostra o QR e confirma com um código. */
    public function setup(Request $request): View|RedirectResponse
    {
        $admin = $this->pending($request);
        if (! $admin) {
            return redirect()->route('login');
        }
        if ($admin->hasTwoFactor()) {
            return redirect()->route('two-factor.challenge');
        }

        // O segredo só vai para o banco depois de confirmado com um código.
        $secret = $request->session()->get('login.setup_secret') ?? Totp::generateSecret();
        $request->session()->put('login.setup_secret', $secret);

        return view('auth.two-factor-setup', [
            'secret' => trim(chunk_split($secret, 4, ' ')),
            'uri' => Totp::uri(config('app.name'), $admin->email, $secret),
        ]);
    }

    public function confirmSetup(Request $request): RedirectResponse
    {
        $admin = $this->pending($request);
        $secret = $request->session()->get('login.setup_secret');
        if (! $admin || ! $secret || $admin->hasTwoFactor()) {
            return redirect()->route('login');
        }

        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        if (! $this->twoFactor->verifyCode($admin, $data['code'], $secret)) {
            throw ValidationException::withMessages(['code' => 'Código inválido. Confira se o horário do celular está certo e tente o código atual.']);
        }

        $admin->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        $codes = $this->twoFactor->regenerateRecoveryCodes($admin);
        $request->session()->forget('login.setup_secret');
        AdminAudit::log('two_factor.enabled', null, [], $admin);

        return $this->completeLogin($request, $admin)->with('recovery_codes', $codes);
    }

    public function destroy(Request $request): RedirectResponse
    {
        AdminAudit::log('logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function completeLogin(Request $request, Admin $admin): RedirectResponse
    {
        $this->forgetPending($request);
        Auth::login($admin);
        $request->session()->regenerate();
        $request->session()->put('last_activity_at', now()->getTimestamp());

        $admin->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        AdminAudit::log('login.success', null, [], $admin);

        return redirect()->intended(route('dashboard'));
    }

    private function pending(Request $request): ?Admin
    {
        $pending = $request->session()->get(self::PENDING);
        $ttl = (int) config('novocorte.security.two_factor_challenge_seconds');
        if (! is_array($pending) || now()->getTimestamp() - (int) $pending['at'] > $ttl) {
            $this->forgetPending($request);

            return null;
        }

        $admin = Admin::query()->find($pending['id']);

        return $admin?->is_active ? $admin : null;
    }

    private function forgetPending(Request $request): void
    {
        $request->session()->forget([self::PENDING, 'login.setup_secret']);
    }
}
