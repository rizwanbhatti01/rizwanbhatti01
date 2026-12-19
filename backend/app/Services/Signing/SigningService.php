<?php

namespace App\Services\Signing;

/**
 * Extensible PDF signing contract.
 * Implementations: DisabledSigner (default), TestSelfSignedSigner (isolated tests only),
 * HsmSigner (future: bank-authorized CA certificate, PAdES, key in HSM/PKCS#11/KMS, trusted timestamp).
 */
interface SigningService
{
    public function name(): string;

    /** True only for signers whose certificates are bank-authorized and trusted. */
    public function isProductionGrade(): bool;

    /** @return string signed PDF bytes. @throws SigningUnavailable */
    public function sign(string $pdf): string;
}
