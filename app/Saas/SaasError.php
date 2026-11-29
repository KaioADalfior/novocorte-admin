<?php

namespace App\Saas;

use RuntimeException;

/** O SaaS respondeu com erro (RFC 7807): validação, regra de negócio, permissão… */
class SaasError extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly string $problem,
        string $message,
        public readonly array $errors = [],
    ) {
        parent::__construct($message);
    }

    public function isValidation(): bool
    {
        return $this->status === 422 && $this->problem === 'validacao';
    }
}
