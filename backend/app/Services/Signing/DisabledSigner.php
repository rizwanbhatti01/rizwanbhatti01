<?php

namespace App\Services\Signing;

class DisabledSigner implements SigningService
{
    public function name(): string { return 'disabled'; }
    public function isProductionGrade(): bool { return false; }
    public function sign(string $pdf): string
    {
        throw new SigningUnavailable('Digital signing is disabled. Configure an authorized signing driver (see docs/SIGNING.md).');
    }
}
