<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PdfAnalysis;
use App\Models\QaReport;
use App\Models\QaTemplate;
use App\Models\Statement;
use App\Services\Analyzer\AnalyzerClient;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AnalysisController extends Controller
{
    private function pdfRule(): array
    {
        return ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:' . config('bank.pdf.max_upload_kb')];
    }

    public function index() { return PdfAnalysis::latest()->limit(100)->get(['id', 'filename', 'sha256', 'size_bytes', 'signature_status', 'technical_ok', 'created_at']); }
    public function show(PdfAnalysis $analysis) { return $analysis; }

    public function store(Request $r, AnalyzerClient $a)
    {
        $r->validate(['file' => $this->pdfRule()]);
        $bytes = file_get_contents($r->file('file')->getRealPath());
        if (!str_starts_with($bytes, '%PDF-')) abort(422, 'Not a valid PDF file.');
        $res = $a->analyze($bytes, basename($r->file('file')->getClientOriginalName()));
        $bad = collect($res['findings'] ?? [])->contains(fn ($f) => $f['severity'] === 'error')
            || ($res['signatures']['overall_status'] ?? '') === 'INVALID';
        $row = PdfAnalysis::create([
            'user_id' => $r->user()->id, 'filename' => $res['filename'], 'sha256' => $res['sha256'], 'size_bytes' => $res['size_bytes'],
            'signature_status' => $res['signatures']['overall_status'] ?? null, 'technical_ok' => !$bad, 'result' => $res,
        ]);
        AuditLogger::log('pdf.analyzed', 'pdf_analysis', $row->id, ['sha256' => $row->sha256]);
        return response()->json($row, 201);
    }

    public function report(PdfAnalysis $analysis)
    {
        AuditLogger::log('pdf.report_downloaded', 'pdf_analysis', $analysis->id);
        return response()->json([
            'report' => 'PDF Technical Analysis', 'generated_at' => now()->toIso8601String(), 'analysis_id' => $analysis->id,
            'result' => $analysis->result,
            'statement' => 'This report describes technical file properties only and does not establish document authenticity.',
        ])->header('Content-Disposition', 'attachment; filename="analysis-' . $analysis->id . '.json"');
    }

    // ---- Quality assurance against OUR OWN approved templates ----
    public function templates() { return QaTemplate::latest()->get(); }

    public function storeTemplate(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:120', 'statement_id' => 'nullable|exists:statements,id',
            'required_texts' => 'array', 'required_texts.*' => 'string|max:200', 'margin_pt' => 'nullable|numeric|min:0|max:100']);
        $baseline = null;
        if (!empty($d['statement_id'])) {   // baseline is one of OUR generated statements
            $baseline = 'qa/' . bin2hex(random_bytes(6)) . '.pdf';
            Storage::disk('local')->copy(Statement::find($d['statement_id'])->path, $baseline);
        }
        $t = QaTemplate::create(['name' => $d['name'], 'baseline_path' => $baseline, 'created_by' => $r->user()->id,
            'spec' => array_filter(['required_texts' => $d['required_texts'] ?? [], 'margin_pt' => $d['margin_pt'] ?? null], fn ($v) => $v !== null)]);
        AuditLogger::log('qa.template_created', 'qa_template', $t->id);
        return response()->json($t, 201);
    }

    public function run(Request $r, AnalyzerClient $a)
    {
        $r->validate(['template_id' => 'nullable|exists:qa_templates,id', 'statement_id' => 'nullable|exists:statements,id',
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:' . config('bank.pdf.max_upload_kb')]]);
        if ($r->filled('statement_id')) {
            $s = Statement::find($r->statement_id);
            $bytes = Storage::disk('local')->get($s->path); $name = $s->reference . '.pdf';
        } elseif ($r->hasFile('file')) {
            $bytes = file_get_contents($r->file('file')->getRealPath()); $name = basename($r->file('file')->getClientOriginalName());
        } else abort(422, 'Provide statement_id or a PDF file.');

        $tpl = $r->filled('template_id') ? QaTemplate::find($r->template_id) : null;
        $base = $tpl?->baseline_path ? Storage::disk('local')->get($tpl->baseline_path) : null;
        $res = $a->compare($bytes, $base, $tpl?->spec ?? []);
        $rep = QaReport::create(['user_id' => $r->user()->id, 'template_id' => $tpl?->id, 'candidate_name' => $name,
            'passed' => $res['passed'], 'result' => $res]);
        AuditLogger::log('qa.run', 'qa_report', $rep->id, ['passed' => $rep->passed]);
        return response()->json($rep, 201);
    }

    public function reports() { return QaReport::latest()->limit(100)->get(['id', 'template_id', 'candidate_name', 'passed', 'created_at']); }
    public function report_(QaReport $report) { return $report; }
}
