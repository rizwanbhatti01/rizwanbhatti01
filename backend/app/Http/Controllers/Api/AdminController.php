<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Account, AuditLog, PdfAnalysis, QaReport, Statement, User};
use App\Services\AuditLogger;
use App\Services\ProductionGuard;
use App\Support\Roles;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function dashboard()
    {
        return [
            'mode' => ProductionGuard::status(),
            'counts' => [
                'statements_generated' => Statement::count(), 'pdf_analyses' => PdfAnalysis::count(),
                'qa_reports' => QaReport::count(), 'validations_passed' => PdfAnalysis::where('technical_ok', true)->count()
                    + QaReport::where('passed', true)->count(),
                'validations_failed' => PdfAnalysis::where('technical_ok', false)->count() + QaReport::where('passed', false)->count(),
            ],
            'recent_activity' => AuditLog::latest('id')->limit(8)->get(['id', 'action', 'entity', 'entity_id', 'created_at']),
            'recent_statements' => Statement::latest()->limit(5)->get(['id', 'reference', 'period_start', 'period_end', 'is_demo', 'created_at']),
            'recent_analyses' => PdfAnalysis::latest()->limit(5)->get(['id', 'filename', 'signature_status', 'created_at']),
        ];
    }

    public function system()
    {
        return ['mode' => ProductionGuard::status(), 'signing_driver' => config('bank.signing.driver'),
            'pdf_engine' => config('bank.pdf.engine'), 'analyzer_url' => config('bank.analyzer.url'),
            'verification_base_url' => config('bank.verification_base_url'),
            'oracle_configured' => filled(config('bank.oracle.host')), 'audit_chain_intact' => AuditLogger::chainIntact()];
    }

    public function audit(Request $r)
    {
        return AuditLog::latest('id')->limit(300)->get()->map(function ($l) use ($r) {
            $a = $l->toArray();
            if (!Roles::allows($r->user()->role, 'view_sensitive')) $a['meta'] = null;  // mask details for auditors
            return $a;
        });
    }

    public function users() { return User::orderBy('id')->get(['id', 'name', 'email', 'role', 'active']); }

    public function storeUser(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:100', 'email' => 'required|email|unique:users',
            'password' => 'required|string|min:12', 'role' => ['required', Rule::in(Roles::ALL)]]);
        $this->guardRole($r, $d['role']);
        $u = User::create($d + ['active' => true]);
        AuditLogger::log('user.created', 'user', $u->id, ['role' => $u->role]);
        return response()->json($u->only('id', 'name', 'email', 'role', 'active'), 201);
    }

    public function updateUser(Request $r, User $user)
    {
        $d = $r->validate(['name' => 'sometimes|string|max:100', 'password' => 'sometimes|string|min:12',
            'role' => ['sometimes', Rule::in(Roles::ALL)], 'active' => 'sometimes|boolean']);
        $this->guardRole($r, $d['role'] ?? $user->role);
        $this->guardRole($r, $user->role);
        if ($user->id === $r->user()->id && (isset($d['role']) || isset($d['active']))) abort(422, 'You cannot change your own role or status.');
        $user->update($d);
        if (isset($d['active']) && !$d['active']) $user->tokens()->delete();
        AuditLogger::log('user.updated', 'user', $user->id, array_keys($d));
        return $user->only('id', 'name', 'email', 'role', 'active');
    }

    /** Only super admins may create/modify super admins. */
    private function guardRole(Request $r, string $role): void
    {
        if ($role === Roles::SUPER_ADMIN && $r->user()->role !== Roles::SUPER_ADMIN) abort(403, 'Only a Super Admin can manage Super Admin accounts.');
    }
}
