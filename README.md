# Novo Corte — Painel administrativo

Painel da plataforma (em produção: `admin.novocorte.daksolucoes.com.br`). Projeto Laravel
**separado** do SaaS, com banco próprio (`novocorte_admin`). Fala com o SaaS só pela API
administrativa assinada (HMAC); nunca acessa o banco `barbersaas`.

- Login com senha **e** código do app autenticador (2FA obrigatório para todos).
- Perfis: Suporte (leitura), Operação, Financeiro e Dono da plataforma. Cada perfil usa a
  credencial da API do mesmo nível, então quem é só leitura nunca dispara uma alteração.
- Auditoria própria (entradas, administradores e cada alteração pedida ao SaaS). O SaaS também
  registra "Painel: <administrador>" do lado dele.
- Agendamento online: o recurso "Agendamento online" (`online_booking`) aparece nos planos e nas
  exceções de cada barbearia. A página da barbearia mostra o "Link de agendamento": no ar ou fora
  do ar (com o motivo), o endereço público e quantos agendamentos entraram pelo link no mês.
  Contratado à parte? Libere o recurso só para ela e deixe Clientes como ilimitado.

## Instalação no computador (Windows/XAMPP)

O SaaS continua em `http://127.0.0.1:8003`; o painel roda em `http://127.0.0.1:8001`.

1. **Banco:** no phpMyAdmin → SQL:
   ```sql
   CREATE DATABASE novocorte_admin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. **Dependências** (PowerShell, na pasta `novocorte-admin`):
   ```powershell
   composer install
   npm install
   npm run build
   copy .env.example .env
   php artisan key:generate
   ```
   Ajuste `DB_USERNAME`/`DB_PASSWORD` no `.env` se o seu MySQL não for `root` sem senha.
3. **Credenciais da API** — na pasta do **SaaS**:
   ```powershell
   php artisan api:emitir leitura
   php artisan api:emitir operacao
   php artisan api:emitir financeiro
   php artisan api:emitir plataforma
   ```
   Cada comando mostra duas linhas (`NC_API_..._TOKEN` e `NC_API_..._SECRET`) uma única vez.
   Cole as 8 linhas no `.env` **do painel**. Não cole em chat, e-mail ou repositório.
4. **Tabelas e primeiro administrador** (pasta do painel):
   ```powershell
   php artisan migrate
   php artisan admin:criar --nome="Seu nome" --email=seu@email.com
   php artisan saas:testar
   ```
   O `saas:testar` precisa do SaaS rodando e deve mostrar as 4 credenciais "ok".
5. **Rodar:** `php artisan serve` (a porta 8001 vem do `.env`) e abra `http://127.0.0.1:8001`.
   No primeiro login, leia o QR code com o app autenticador e guarde os códigos de recuperação.

## Testes

```powershell
php artisan test
```

Os testes não falam com um SaaS de verdade (`Http::fake`) e usam SQLite em memória (esperado: 37).
Com o SaaS rodando, `php artisan saas:contrato` confere o contrato de verdade.

## Comandos

| Comando | O que faz |
|---|---|
| `php artisan admin:criar` | Cria administrador (`--perfil=leitura\|operacao\|financeiro\|plataforma`, padrão plataforma) |
| `php artisan saas:testar` | Confere a ligação com o SaaS e as 4 credenciais |
| `php artisan saas:contrato` | Teste de contrato (só leitura) contra o SaaS real: as respostas têm tudo o que as telas usam |

## Se algo der errado

- **"Não deu para falar com o SaaS"**: o SaaS não está rodando em `NC_SAAS_URL`. Nada é alterado.
- **"O SaaS recusou a credencial do painel"**: credencial expirada ou revogada. Na pasta do SaaS,
  `php artisan api:rotacionar <nivel>` e atualize o `.env` do painel (a antiga vale mais 24 h).
- **Perdeu o celular**: entre com um código de recuperação, ou peça a outro dono da plataforma
  para "Zerar autenticador" em Administradores.

## Hospedagem (VPS com Easypanel)

Imagem pronta: `Dockerfile` + `docker/` (Apache + PHP 8.4, migrações ao subir). Passo a passo
completo, junto com o SaaS, em `saas/docs/08-EASYPANEL.md`.

