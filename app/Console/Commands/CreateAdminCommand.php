<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Support\AdminAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Cria um administrador pelo terminal (o primeiro dono da plataforma, por exemplo). */
class CreateAdminCommand extends Command
{
    protected $signature = 'admin:criar {--nome=} {--email=} {--perfil=plataforma : leitura, operacao, financeiro ou plataforma}';

    protected $description = 'Cria um administrador do painel (a senha é pedida sem aparecer na tela)';

    public function handle(): int
    {
        $data = [
            'name' => $this->option('nome') ?: $this->ask('Nome'),
            'email' => mb_strtolower(trim((string) ($this->option('email') ?: $this->ask('E-mail')))),
            'role' => $this->option('perfil'),
            'password' => $this->secret('Senha (mín. 10 caracteres, letras e números)'),
        ];
        $data['password_confirmation'] = $this->secret('Repita a senha');

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:191', Rule::unique('admins', 'email')],
            'role' => ['required', Rule::in(array_keys(Admin::roles()))],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $admin = new Admin(['name' => $data['name'], 'email' => $data['email'], 'role' => $data['role'], 'is_active' => true]);
        $admin->password = $data['password'];
        $admin->save();
        AdminAudit::log('admin.created', $admin->email, ['role' => $admin->role, 'via' => 'terminal'], $admin);

        $this->info("Administrador {$admin->name} ({$admin->roleLabel()}) criado.");
        $this->line('No primeiro login ele vai configurar o app autenticador (Google Authenticator, Microsoft Authenticator, Authy...).');

        return self::SUCCESS;
    }
}
