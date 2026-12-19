# Production authorization checklist
Record the reference of each approval in `.env` (all required): `AUTH_BANK_WRITTEN_REF`, `AUTH_IT_SECURITY_REF`, `AUTH_ORACLE_REF`,
`AUTH_KYC_LEDGER_REF`, `AUTH_BRANDING_REF`, `AUTH_ISSUANCE_AUDIT_REF`; then `APP_MODE=production`, `PRODUCTION_ENABLED=true`.
- [ ] Written bank authorization  - [ ] IT & Security approval  - [ ] Approved Oracle connectivity
- [ ] Approved KYC + ledger data access  - [ ] Authorized branding & statement template (signed-off PDF)
- [ ] Approved issuance & audit process  - [ ] Retention/deletion policy configured  - [ ] Seed users removed, SSO/MFA enabled
- [ ] Verification domain owned by the bank  - [ ] Production signing (HSM + CA) approved  - [ ] Penetration test completed
