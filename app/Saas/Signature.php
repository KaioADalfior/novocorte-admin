<?php

namespace App\Saas;

use Symfony\Component\HttpFoundation\Request as SymfonyRequest;

/**
 * Assinatura HMAC-SHA256 das chamadas à API administrativa do SaaS.
 * CÓPIA de App\AdminApi\Signature do SaaS (os dois projetos não compartilham
 * código). Se o formato mudar lá, mude aqui também. Texto assinado:
 *   MÉTODO \n CAMINHO \n QUERY normalizada \n HORÁRIO \n NONCE \n ADMINISTRADOR \n sha256(corpo)
 */
final class Signature
{
    public static function canonical(string $method, string $path, ?string $query, string $timestamp, string $nonce, string $actor, string $body): string
    {
        $query = $query === null || $query === '' ? '' : SymfonyRequest::normalizeQueryString($query);

        return implode("\n", [strtoupper($method), '/'.ltrim($path, '/'), $query, $timestamp, $nonce, $actor, hash('sha256', $body)]);
    }

    /** @return array<string, string> */
    public static function headers(string $token, string $secret, string $method, string $path, ?string $query, string $body, string $actor): array
    {
        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));
        $actor = rawurlencode($actor);

        return [
            'Authorization' => 'Bearer '.$token,
            'X-NC-Timestamp' => $timestamp,
            'X-NC-Nonce' => $nonce,
            'X-NC-Actor' => $actor,
            'X-NC-Signature' => hash_hmac('sha256', self::canonical($method, $path, $query, $timestamp, $nonce, $actor, $body), $secret),
            'Accept' => 'application/json',
        ];
    }
}
