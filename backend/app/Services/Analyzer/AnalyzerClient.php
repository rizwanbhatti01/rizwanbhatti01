<?php

namespace App\Services\Analyzer;

use Illuminate\Support\Facades\Http;

/** Thin client for the Python PDF analysis service. */
class AnalyzerClient
{
    private function http()
    {
        return Http::withHeaders(['X-Service-Token' => (string) config('bank.analyzer.token')])
            ->timeout(config('bank.analyzer.timeout'))->baseUrl(config('bank.analyzer.url'));
    }

    public function analyze(string $bytes, string $name): array
    {
        return $this->http()->attach('file', $bytes, $name)->post('/analyze')->throw()->json();
    }

    public function compare(string $candidate, ?string $baseline, array $spec): array
    {
        $r = $this->http()->attach('candidate', $candidate, 'candidate.pdf');
        if ($baseline) $r = $r->attach('baseline', $baseline, 'baseline.pdf');
        return $r->post('/qa/compare', ['spec' => json_encode((object) $spec)])->throw()->json();
    }

    public function renderPng(string $bytes, int $page = 1): string
    {
        return $this->http()->attach('file', $bytes, 'f.pdf')->post('/render', ['page' => $page])->throw()->body();
    }

    public function signTest(string $bytes): string
    {
        return $this->http()->attach('file', $bytes, 'f.pdf')->post('/sign-test')->throw()->body();
    }
}
