<?php

namespace App\Services\Pdf;

use App\Support\Money;
use Illuminate\Support\Facades\Storage;

/** Turns statement data + branding into a PDF via the configured (replaceable) PdfEngine. */
class StatementRenderer
{
    public function __construct(private PdfEngine $engine) {}

    public function render(array $branding, array $account, array $calc, array $meta): string
    {
        $logo = null;
        if (!empty($branding['logo_path']) && Storage::disk('local')->exists($branding['logo_path'])) {
            $mime = Storage::disk('local')->mimeType($branding['logo_path']);
            $logo = 'data:' . $mime . ';base64,' . base64_encode(Storage::disk('local')->get($branding['logo_path']));
        }
        $layout = $branding['layout'] ?? [];
        $html = view('pdf.statement', [
            'b' => $branding, 'logo' => $logo, 'layout' => $layout, 'acc' => $account, 'calc' => $calc, 'm' => $meta,
            'fmt' => fn ($v) => Money::format($v),
        ])->render();

        $footer = $meta['reference'] . ($meta['fixture'] ? '  |  ' . config('bank.fixture_provenance_text') : '');
        return $this->engine->render($html, [
            'title' => 'Account Statement ' . $meta['reference'],
            'author' => $branding['bank_name'] ?? null,
            'subject' => 'Account statement ' . $meta['period_start'] . ' to ' . $meta['period_end'],
            'keywords' => $meta['fixture'] ? 'test-fixture' : null,
            'footer_left' => $footer,
        ]);
    }
}
