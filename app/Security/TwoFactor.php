<?php

namespace App\Security;

use App\Models\Admin;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Regras do 2FA do painel: confere código (sem reuso) e códigos de recuperação. */
class TwoFactor
{
    public const RECOVERY_CODES = 8;

    /** Código do autenticador. O mesmo código não vale duas vezes (replay). */
    public function verifyCode(Admin $admin, string $code, ?string $secret = null): bool
    {
        $secret ??= $admin->two_factor_secret;
        if (! $secret) {
            return false;
        }

        $step = Totp::verify($secret, $code);
        if ($step === null) {
            return false;
        }

        $key = 'two-factor:last-step:'.($admin->id ?? 'novo');
        $last = (int) Cache::get($key, -1);
        if ($step <= $last) {
            return false;
        }
        Cache::put($key, $step, now()->addMinutes(5));

        return true;
    }

    /** Usa (e queima) um código de recuperação. */
    public function useRecoveryCode(Admin $admin, string $code): bool
    {
        $hash = self::hashCode($code);
        $codes = (array) $admin->two_factor_recovery_codes;
        $index = array_search($hash, $codes, true);
        if ($index === false) {
            return false;
        }

        unset($codes[$index]);
        $admin->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

        return true;
    }

    /**
     * Gera códigos novos (os antigos deixam de valer). Devolve os códigos em
     * texto para mostrar UMA vez; no banco fica só o hash.
     *
     * @return list<string>
     */
    public function regenerateRecoveryCodes(Admin $admin): array
    {
        $plain = [];
        for ($i = 0; $i < self::RECOVERY_CODES; $i++) {
            $plain[] = strtolower(Str::random(5).'-'.Str::random(5));
        }
        $admin->forceFill(['two_factor_recovery_codes' => array_map(self::hashCode(...), $plain)])->save();

        return $plain;
    }

    public static function hashCode(string $code): string
    {
        return hash_hmac('sha256', strtolower(trim($code)), (string) config('app.key'));
    }
}
