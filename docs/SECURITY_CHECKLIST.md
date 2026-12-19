# Security checklist
- [ ] `APP_DEBUG=false`, strong `APP_KEY`, HTTPS only, `FRONTEND_URL` set to the real origin
- [ ] Unique `ANALYZER_TOKEN`; analyzer bound to localhost/private network only; `ALLOW_TEST_SIGNING` unset
- [ ] Secrets from a vault; no credentials/private keys in the repo or `.env` committed
- [ ] Default seeded accounts removed; password policy/MFA; token lifetime reviewed (8h)
- [ ] Storage is private (`storage/app/private`); no public statement URLs; downloads are authenticated & audited
- [ ] Upload limits/type checks verified; antivirus scan for uploads in production
- [ ] Audit log shipped to WORM/SIEM; DB trigger blocking UPDATE/DELETE on `audit_logs`
- [ ] Sensitive data masked for roles without `view_sensitive`; PII not logged
- [ ] Dependency scanning (`composer audit`, `npm audit`, `pip-audit`)
