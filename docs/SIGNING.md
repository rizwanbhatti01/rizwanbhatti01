# Digital signing architecture
`SigningService` (`app/Services/Signing`) selected by `SIGNING_DRIVER`: `none` (default, refuses), `test` (isolated self-signed; analyzer needs `ALLOW_TEST_SIGNING=1`; refused when production is unlocked; labelled "NOT TRUSTED"), `hsm` (to implement).
Production needs: bank-authorized CA certificate chain, key in HSM/PKCS#11/KMS (never in source or `.env`), RFC 3161 timestamps, PAdES profile approval, revocation checking.
Suggested path: pyHanko `PKCS11Signer` in the analyzer service behind the service token. Verify output with the Analyzer using `TRUST_ROOTS_DIR` set to the bank's root certificates.
