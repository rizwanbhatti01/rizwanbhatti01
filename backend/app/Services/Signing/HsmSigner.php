<?php

namespace App\Services\Signing;

/**
 * FUTURE: production signer. Intentionally unimplemented until the bank provides:
 *  - a bank-authorized CA-issued signing certificate (chain + revocation endpoints),
 *  - key custody in an HSM / PKCS#11 module / cloud KMS (private key never leaves it, never in source/.env),
 *  - a trusted timestamp authority (RFC 3161),
 *  - approval of the PAdES profile (B-B / B-T / B-LT).
 * Suggested implementation: a pyHanko PKCS11Signer in the analyzer service behind an authenticated endpoint.
 */
class HsmSigner implements SigningService
{
    public function name(): string { return 'hsm'; }
    public function isProductionGrade(): bool { return true; }
    public function sign(string $pdf): string
    {
        throw new SigningUnavailable('HSM signing is not configured.');
    }
}
