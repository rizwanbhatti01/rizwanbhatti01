<?php

namespace App\Services\Ledger;

/**
 * Read-only source of customer/account/ledger data for statements.
 * Production implementation reads Oracle (KYC + official ledger); demo reads local fictional data.
 *
 * Shapes:
 *  account(): [account_id, account_number, iban, account_type, currency, opening_balance,
 *              customer_name, address, address_verified, is_demo]
 *  transactions(): list of [posted_at(Y-m-d H:i:s), channel, type, description, transaction_id, credit, debit]
 */
interface LedgerRepository
{
    public function account(int|string $accountId): ?array;

    /** Balance (string decimal) at the start of $date, per the bank's accounting rules. */
    public function balanceBefore(int|string $accountId, string $date): string;

    public function transactions(int|string $accountId, string $from, string $to): array;
}
