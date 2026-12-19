<?php

namespace App\Services\Ledger;

use App\Exceptions\StatementBlocked;
use App\Services\ProductionGuard;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Oracle integration layer (READ-ONLY). Requires the yajra/laravel-oci8 driver and a database connection
 * named "oracle" (see docs/ORACLE_INTEGRATION.md). Column names are placeholders that the bank's DBAs must
 * map to the approved views; this class never writes to Oracle.
 */
class OracleLedgerRepository implements LedgerRepository
{
    private function db()
    {
        if (!ProductionGuard::isUnlocked()) {
            throw new StatementBlocked('Production is locked: Oracle access is disabled until bank authorization is recorded.', 'production_locked');
        }
        return DB::connection('oracle');
    }

    public function account(int|string $accountId): ?array
    {
        $r = $this->db()->table(config('bank.oracle.kyc_view'))->where('ACCOUNT_ID', $accountId)->first();
        if (!$r) return null;
        return [
            'account_id' => $r->account_id, 'account_number' => $r->account_number, 'iban' => $r->iban,
            'account_type' => $r->account_type, 'currency' => $r->currency,
            'opening_balance' => Money::norm($r->opening_balance),
            'customer_name' => $r->customer_name, 'address' => $r->address,
            'address_verified' => strtoupper((string) $r->address_verified) === 'Y', 'is_demo' => false,
        ];
    }

    public function balanceBefore(int|string $accountId, string $date): string
    {
        // Use the bank's approved accounting rule (e.g. EOD ledger balance of the previous business day).
        $r = $this->db()->table(config('bank.oracle.ledger_view'))
            ->where('ACCOUNT_ID', $accountId)->where('POSTED_AT', '<', $date)->selectRaw('SUM(CREDIT - DEBIT) AS net')->first();
        $a = $this->account($accountId);
        return Money::add($a['opening_balance'], Money::norm($r->net ?? 0));
    }

    public function transactions(int|string $accountId, string $from, string $to): array
    {
        return $this->db()->table(config('bank.oracle.ledger_view'))->where('ACCOUNT_ID', $accountId)
            ->whereBetween('POSTED_AT', [$from, $to . ' 23:59:59'])->orderBy('POSTED_AT')->orderBy('TXN_SEQ')->get()
            ->map(fn ($t) => [
                'posted_at' => (string) $t->posted_at, 'channel' => $t->channel, 'type' => $t->txn_type,
                'description' => $t->description, 'transaction_id' => $t->transaction_id,
                'credit' => Money::norm($t->credit), 'debit' => Money::norm($t->debit),
            ])->all();
    }
}
