<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\AdminAuditLog;

/** Grava a auditoria do painel. Nunca registre senha, token, segredo ou código. */
final class AdminAudit
{
    public static function log(string $action, ?string $target = null, array $metadata = [], ?Admin $admin = null): void
    {
        $admin ??= auth()->user();
        $request = request();

        rescue(fn () => AdminAuditLog::query()->create([
            'admin_id' => $admin?->id,
            'admin_name' => $admin?->name,
            'action' => $action,
            'target' => $target ? mb_substr($target, 0, 191) : null,
            'metadata' => $metadata ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => mb_substr((string) $request?->userAgent(), 0, 255),
        ]), report: true);
    }
}
