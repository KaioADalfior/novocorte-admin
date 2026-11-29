<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Auditoria do próprio painel (logins, administradores, alterações pedidas ao SaaS). */
class PanelAuditController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'acao' => ['nullable', 'string', 'max:80'],
            'admin' => ['nullable', 'integer'],
            'de' => ['nullable', 'date_format:Y-m-d'],
            'ate' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $logs = AdminAuditLog::query()
            ->when($filters['acao'] ?? null, fn ($q, $a) => $q->where('action', $a))
            ->when($filters['admin'] ?? null, fn ($q, $a) => $q->where('admin_id', $a))
            ->when($filters['de'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', $d.' 00:00:00'))
            ->when($filters['ate'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', $d.' 23:59:59'))
            ->latest('id')->paginate(30)->withQueryString();

        return view('panel-audit.index', [
            'logs' => $logs,
            'filters' => $filters,
            'admins' => \App\Models\Admin::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
