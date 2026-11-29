<?php

namespace App\Saas;

use App\Models\Admin;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Único jeito do painel falar com o SaaS: chamadas assinadas à API
 * administrativa, com a credencial do PERFIL do administrador logado.
 */
class SaasClient
{
    public function __construct(private readonly Admin $admin)
    {
    }

    public static function for(Admin $admin): self
    {
        return new self($admin);
    }

    public function get(string $path, array $query = []): array
    {
        return $this->send('GET', $path, $query);
    }

    public function post(string $path, ?array $data = null, ?string $idempotencyKey = null): array
    {
        return $this->send('POST', $path, [], $data, $idempotencyKey);
    }

    public function patch(string $path, array $data): array
    {
        return $this->send('PATCH', $path, [], $data);
    }

    public function put(string $path, array $data): array
    {
        return $this->send('PUT', $path, [], $data);
    }

    public function delete(string $path): array
    {
        return $this->send('DELETE', $path);
    }

    private function send(string $method, string $path, array $query = [], ?array $data = null, ?string $idempotencyKey = null): array
    {
        $credential = config('novocorte.credentials.'.$this->admin->role);
        if (empty($credential['token']) || empty($credential['secret'])) {
            throw new SaasUnavailable("A credencial \"{$this->admin->role}\" não está no .env do painel (NC_API_".strtoupper($this->admin->role).'_TOKEN / _SECRET).');
        }

        $path = rtrim(config('novocorte.api_prefix'), '/').'/'.ltrim($path, '/');
        $query = array_filter($query, fn ($v) => $v !== null && $v !== '');
        $queryString = $query === [] ? null : \Symfony\Component\HttpFoundation\Request::normalizeQueryString(http_build_query($query, '', '&', PHP_QUERY_RFC3986));
        $body = $data === null ? '' : json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $headers = Signature::headers($credential['token'], $credential['secret'], $method, $path, $queryString, $body, $this->admin->actorLabel());
        if ($idempotencyKey) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        $url = config('novocorte.saas_url').$path.($queryString ? '?'.$queryString : '');

        try {
            $request = Http::withHeaders($headers)->timeout(config('novocorte.timeout'))->connectTimeout(5);
            $response = $body === ''
                ? $request->send($method, $url)
                : $request->withBody($body, 'application/json')->send($method, $url);
        } catch (ConnectionException $e) {
            Log::warning('SaaS indisponível', ['url' => $method.' '.$path, 'erro' => $e->getMessage()]);

            throw new SaasUnavailable('Não foi possível falar com o SaaS em '.config('novocorte.saas_url').'. Ele está rodando?');
        }

        $json = $response->json();
        if ($response->successful()) {
            return is_array($json) ? $json : [];
        }

        $problem = is_array($json) ? (string) ($json['code'] ?? 'erro') : 'erro';
        $detail = is_array($json) ? (string) ($json['detail'] ?? $json['title'] ?? 'Erro no SaaS.') : 'Erro no SaaS.';

        if ($response->status() >= 500) {
            Log::error('SaaS respondeu erro', ['url' => $method.' '.$path, 'status' => $response->status(), 'code' => $problem]);

            throw new SaasUnavailable('O SaaS respondeu com erro interno. Tente de novo em instantes.');
        }
        if ($response->status() === 401) {
            // Credencial do painel errada, expirada ou revogada: problema de configuração.
            Log::critical('Credencial do painel recusada pelo SaaS', ['perfil' => $this->admin->role, 'code' => $problem]);

            throw new SaasUnavailable('O SaaS recusou a credencial do painel ('.$problem.'). Gere uma nova com php artisan api:rotacionar '.$this->admin->role.' na pasta do SaaS.');
        }

        throw new SaasError($response->status(), $problem, $detail, is_array($json['erros'] ?? null) ? $json['erros'] : []);
    }
}
