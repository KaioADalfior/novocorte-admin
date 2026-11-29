<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PanelAuditController;
use App\Http\Controllers\Saas\DashboardController;
use App\Http\Controllers\Saas\InvoiceController;
use App\Http\Controllers\Saas\PlanController;
use App\Http\Controllers\Saas\PlatformController;
use App\Http\Controllers\Saas\TenantActionController;
use App\Http\Controllers\Saas\TenantController;
use Illuminate\Support\Facades\Route;

/*
| Painel administrativo Novo Corte. Tudo o que é do SaaS passa pela API
| administrativa (App\Saas\SaasClient). Cada rota exige a permissão do perfil.
*/

Route::pattern('tenant', '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}');
Route::pattern('number', '[A-Za-z0-9\-]{1,30}');
Route::pattern('user', '[0-9]+');
Route::pattern('plan', '[0-9]+');
Route::pattern('lockout', '[0-9]+');
Route::pattern('release', '[0-9]+');

// Entrada: senha → 2FA (ou configuração do 2FA no primeiro acesso).
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:20,1')->name('login.store');
    Route::get('verificacao', [LoginController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('verificacao', [LoginController::class, 'verify'])->middleware('throttle:20,1')->name('two-factor.verify');
    Route::get('autenticador', [LoginController::class, 'setup'])->name('two-factor.setup');
    Route::post('autenticador', [LoginController::class, 'confirmSetup'])->middleware('throttle:20,1')->name('two-factor.confirm');
});

Route::middleware(['auth', 'admin.active'])->group(function () {
    Route::post('sair', [LoginController::class, 'destroy'])->name('logout');

    Route::get('minha-conta', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('minha-conta/senha', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::post('minha-conta/codigos', [AccountController::class, 'regenerateRecoveryCodes'])->name('account.recovery-codes');

    Route::get('/', DashboardController::class)->name('dashboard');

    // Barbearias
    Route::get('barbearias', [TenantController::class, 'index'])->middleware('can.admin:tenants:ler')->name('tenants.index');
    Route::get('barbearias/nova', [TenantController::class, 'create'])->middleware('can.admin:tenants:escrever')->name('tenants.create');
    Route::post('barbearias', [TenantController::class, 'store'])->middleware('can.admin:tenants:escrever')->name('tenants.store');
    Route::get('barbearias/{tenant}', [TenantController::class, 'show'])->middleware('can.admin:tenants:ler')->name('tenants.show');
    Route::get('barbearias/{tenant}/editar', [TenantController::class, 'edit'])->middleware('can.admin:tenants:escrever')->name('tenants.edit');
    Route::put('barbearias/{tenant}', [TenantController::class, 'update'])->middleware('can.admin:tenants:escrever')->name('tenants.update');
    Route::get('barbearias/{tenant}/contato', [TenantController::class, 'contact'])->middleware('can.admin:tenants:contato')->name('tenants.contact');

    Route::post('barbearias/{tenant}/bloquear', [TenantActionController::class, 'block'])->middleware('can.admin:tenants:status')->name('tenants.block');
    Route::post('barbearias/{tenant}/desbloquear', [TenantActionController::class, 'unblock'])->middleware('can.admin:tenants:status')->name('tenants.unblock');
    Route::post('barbearias/{tenant}/suspender', [TenantActionController::class, 'suspend'])->middleware('can.admin:tenants:status')->name('tenants.suspend');
    Route::post('barbearias/{tenant}/reativar', [TenantActionController::class, 'reactivate'])->middleware('can.admin:tenants:status')->name('tenants.reactivate');
    Route::post('barbearias/{tenant}/plano', [TenantActionController::class, 'changePlan'])->middleware('can.admin:cobranca:escrever')->name('tenants.plan');
    Route::post('barbearias/{tenant}/faturas', [TenantActionController::class, 'issueInvoice'])->middleware('can.admin:cobranca:escrever')->name('tenants.invoices.store');
    Route::put('barbearias/{tenant}/limites', [TenantActionController::class, 'limits'])->middleware('can.admin:tenants:escrever')->name('tenants.limits');
    Route::put('barbearias/{tenant}/funcionalidades', [TenantActionController::class, 'features'])->middleware('can.admin:tenants:escrever')->name('tenants.features');
    Route::post('barbearias/{tenant}/usuarios/{user}/status', [TenantActionController::class, 'userStatus'])->middleware('can.admin:tenants:escrever')->name('tenants.users.status');
    Route::post('barbearias/{tenant}/usuarios/{user}/senha', [TenantActionController::class, 'userPassword'])->middleware('can.admin:tenants:escrever')->name('tenants.users.password');

    // Cobrança
    Route::get('faturas', [InvoiceController::class, 'index'])->middleware('can.admin:cobranca:ler')->name('invoices.index');
    Route::post('faturas/{number}/pagar', [InvoiceController::class, 'pay'])->middleware('can.admin:cobranca:escrever')->name('invoices.pay');
    Route::post('faturas/{number}/cancelar', [InvoiceController::class, 'cancel'])->middleware('can.admin:cobranca:escrever')->name('invoices.cancel');

    // Planos
    Route::get('planos', [PlanController::class, 'index'])->middleware('can.admin:planos:ler')->name('plans.index');
    Route::get('planos/novo', [PlanController::class, 'create'])->middleware('can.admin:planos:escrever')->name('plans.create');
    Route::post('planos', [PlanController::class, 'store'])->middleware('can.admin:planos:escrever')->name('plans.store');
    Route::get('planos/{plan}/editar', [PlanController::class, 'edit'])->middleware('can.admin:planos:escrever')->name('plans.edit');
    Route::put('planos/{plan}', [PlanController::class, 'update'])->middleware('can.admin:planos:escrever')->name('plans.update');

    // Segurança e plataforma
    Route::get('auditoria', [PlatformController::class, 'audit'])->middleware('can.admin:auditoria:ler')->name('audit.index');
    Route::get('logins-bloqueados', [PlatformController::class, 'lockouts'])->middleware('can.admin:seguranca:ler')->name('lockouts.index');
    Route::delete('logins-bloqueados/{lockout}', [PlatformController::class, 'releaseLockout'])->middleware('can.admin:seguranca:escrever')->name('lockouts.destroy');
    Route::delete('logins-bloqueados', [PlatformController::class, 'releaseAllLockouts'])->middleware('can.admin:seguranca:escrever')->name('lockouts.destroy-all');
    Route::get('versoes', [PlatformController::class, 'releases'])->middleware('can.admin:config:ler')->name('releases.index');
    Route::post('versoes', [PlatformController::class, 'storeRelease'])->middleware('can.admin:versoes:escrever')->name('releases.store');
    Route::delete('versoes/{release}', [PlatformController::class, 'destroyRelease'])->middleware('can.admin:versoes:escrever')->name('releases.destroy');
    Route::get('configuracoes', [PlatformController::class, 'settings'])->middleware('can.admin:config:ler')->name('settings.edit');
    Route::put('configuracoes', [PlatformController::class, 'updateSettings'])->middleware('can.admin:config:escrever')->name('settings.update');

    // Só o dono da plataforma: administradores e auditoria do painel.
    Route::middleware('can.admin:owner')->group(function () {
        Route::get('administradores', [AdminController::class, 'index'])->name('admins.index');
        Route::get('administradores/novo', [AdminController::class, 'create'])->name('admins.create');
        Route::post('administradores', [AdminController::class, 'store'])->name('admins.store');
        Route::get('administradores/{admin}/editar', [AdminController::class, 'edit'])->name('admins.edit');
        Route::put('administradores/{admin}', [AdminController::class, 'update'])->name('admins.update');
        Route::post('administradores/{admin}/senha', [AdminController::class, 'resetPassword'])->name('admins.password');
        Route::post('administradores/{admin}/autenticador', [AdminController::class, 'resetTwoFactor'])->name('admins.two-factor');
        Route::get('auditoria-do-painel', PanelAuditController::class)->name('panel-audit.index');
    });
});
