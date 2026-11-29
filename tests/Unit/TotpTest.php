<?php

namespace Tests\Unit;

use App\Security\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    /** Vetores oficiais da RFC 6238 (SHA-1), últimos 6 dígitos. */
    public function test_rfc_6238_vectors(): void
    {
        $secret = Totp::base32Encode('12345678901234567890');
        $this->assertSame('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', $secret);

        foreach ([59 => '287082', 1111111109 => '081804', 1111111111 => '050471', 1234567890 => '005924', 2000000000 => '279037'] as $time => $code) {
            $this->assertSame($code, Totp::code($secret, Totp::timestep($time)), "t={$time}");
        }
    }

    public function test_verify_accepts_one_step_of_clock_drift_only(): void
    {
        $secret = Totp::generateSecret();
        $now = 1_800_000_000;
        $code = Totp::code($secret, Totp::timestep($now));

        $this->assertNotNull(Totp::verify($secret, $code, $now));
        $this->assertNotNull(Totp::verify($secret, $code, $now + 30));
        $this->assertNull(Totp::verify($secret, $code, $now + 90));
        $this->assertNull(Totp::verify($secret, 'abcdef', $now));
        $this->assertSame(32, strlen($secret));
        $this->assertSame($secret, Totp::base32Encode(Totp::base32Decode($secret)));
    }

    public function test_uri_for_authenticator_apps(): void
    {
        $uri = Totp::uri('Novo Corte Admin', 'ana@x.dev', 'ABC');
        $this->assertStringStartsWith('otpauth://totp/Novo%20Corte%20Admin%3Aana%40x.dev?secret=ABC&issuer=Novo%20Corte%20Admin', $uri);
    }
}
