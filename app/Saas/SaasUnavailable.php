<?php

namespace App\Saas;

use RuntimeException;

/** SaaS fora do ar, lento demais ou credencial do painel não configurada. */
class SaasUnavailable extends RuntimeException
{
}
