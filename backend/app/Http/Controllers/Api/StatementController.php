<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Statement;
use App\Services\Analyzer\AnalyzerClient;
use App\Services\AuditLogger;
use App\Services\Signing\SigningService;
use App\Services\Signing\SigningUnavailable;
use App\Services\StatementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StatementController extends Controller
{
    public function index()
    {
        return Statement::with('account.customer:id,full_name')->latest()->limit(100)->get();
    }

    public function store(Request $r, StatementService $svc)
    {
        $d = $r->validate(['account_id' => 'required|integer', 'period_start' => 'required|date', 'period_end' => 'required|date',
            'issue_date' => 'nullable|date']);
        $s = $svc->generate($r->user(), $d['account_id'], $d['period_start'], $d['period_end'], $d['issue_date'] ?? null);
        return response()->json($s, 201);
    }

    /** Authenticated, audited download. Statements are never served from public storage. */
    public function file(Request $r, Statement $statement)
    {
        AuditLogger::log('statement.downloaded', 'statement', $statement->id, ['inline' => $r->boolean('inline')]);
        return response(Storage::disk('local')->get($statement->path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($r->boolean('inline') ? 'inline' : 'attachment') . '; filename="' . $statement->reference . '.pdf"',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function png(Request $r, Statement $statement, AnalyzerClient $a)
    {
        return response($a->renderPng(Storage::disk('local')->get($statement->path), (int) $r->query('page', 1)), 200, ['Content-Type' => 'image/png']);
    }

    public function signTest(Statement $statement, SigningService $signer)
    {
        try {
            $signed = $signer->sign(Storage::disk('local')->get($statement->path));
        } catch (SigningUnavailable $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }
        $path = 'statements/' . $statement->reference . '.signed-test.pdf';
        Storage::disk('local')->put($path, $signed);
        $statement->update(['signed' => true, 'signing_note' => 'Signed by ' . $signer->name() . ' (NOT a trusted bank certificate)', 'path' => $path, 'sha256' => hash('sha256', $signed)]);
        AuditLogger::log('statement.signed_test', 'statement', $statement->id, ['signer' => $signer->name()]);
        return $statement;
    }

    public function revoke(Request $r, Statement $statement)
    {
        $d = $r->validate(['reason' => 'required|string|min:5|max:200']);
        if ($statement->status === 'revoked') abort(409, 'Statement is already revoked.');
        $statement->update(['status' => 'revoked', 'revoked_at' => now(), 'revoke_reason' => $d['reason']]);
        AuditLogger::log('statement.revoked', 'statement', $statement->id, ['reason' => $d['reason']]);
        return $statement;
    }

    /** Public, minimal verification result. Never returns customer data. */
    public function verify(string $reference)
    {
        $s = Statement::where('reference', $reference)->first();
        AuditLogger::log('verify.lookup', 'statement', $s?->id, ['reference' => $reference]);
        if (!$s) return response()->json(['result' => 'not_found']);
        if ($s->status === 'revoked') return response()->json(['result' => 'revoked']);
        if ($s->is_demo) return response()->json(['result' => 'test_fixture', 'note' => 'Not an official statement.']);
        return response()->json(['result' => $s->status, 'issue_date' => $s->issue_date->toDateString()]);
    }
}
