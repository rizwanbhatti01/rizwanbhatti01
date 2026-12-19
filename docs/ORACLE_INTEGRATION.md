# Oracle integration guide
1. `composer require yajra/laravel-oci8` and enable the PHP `oci8` extension (Oracle Instant Client).
2. Add an `oracle` connection in `config/database.php` reading `ORACLE_HOST`, `ORACLE_PORT`, `ORACLE_SERVICE_NAME`, `ORACLE_USERNAME`, `ORACLE_PASSWORD` (from a secret store, never committed).
3. Ask DBAs for **read-only** views (`ORACLE_KYC_VIEW`, `ORACLE_LEDGER_VIEW`) with a dedicated least-privilege account.
   KYC view: `ACCOUNT_ID, ACCOUNT_NUMBER, IBAN, ACCOUNT_TYPE, CURRENCY, OPENING_BALANCE, CUSTOMER_NAME, ADDRESS, ADDRESS_VERIFIED ('Y'/'N')`.
   Ledger view: `ACCOUNT_ID, POSTED_AT, TXN_SEQ, CHANNEL, TXN_TYPE, DESCRIPTION, TRANSACTION_ID, CREDIT, DEBIT`.
4. Map columns in `app/Services/Ledger/OracleLedgerRepository.php` and implement the bank's approved opening-balance rule in `balanceBefore()`.
5. Production binding happens automatically only when `ProductionGuard::isUnlocked()`; otherwise the demo repository is used and Oracle calls throw `StatementBlocked`.
6. Use TLS/Oracle Native Network Encryption; restrict network access to the API host.
