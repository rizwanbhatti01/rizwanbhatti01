<?php

namespace App\Services\Signing;

use App\Services\Analyzer\AnalyzerClient;
use App\Services\ProductionGuard;

/** Isolated technical testing ONLY. Self-signed, never trusted, never described as a bank certificate. */
class TestSelfSignedSigner implements SigningService
{
    public function __construct(private AnalyzerClient $client) {}
    public function name(): string { return 'test-self-signed'; }
    public function isProductionGrade(): bool { return false; }
    public function sign(string $pdf): string
    {
        if (ProductionGuard::isUnlocked()) {
            throw new SigningUnavailable('Self-signed test signing is not allowed when production is unlocked.');
        }
        try {
            return $this->client->signTest($pdf);
        } catch (\Throwable $e) {
            throw new SigningUnavailable('Test signer unavailable (analyzer must run with ALLOW_TEST_SIGNING=1).');
        }
    }
}
