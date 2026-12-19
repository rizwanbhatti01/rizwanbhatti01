<?php

namespace App\Services\Ledger;

use App\Models\Account;
use App\Models\Transaction;
use App\Support\Money;

class DemoLedgerRepository implements LedgerRepository
{
    public function account(int|string $accountId): ?array
    {
        $a = Account::with('customer')->find($accountId);
        if (!$a) return null;
        return [
            'account_id' => $a->id, 'account_number' => $a->account_number, 'iban' => $a->iban,
            'account_type' => $a->account_type, 'currency' => $a->currency,
            'opening_balance' => Money::norm($a->opening_balance),
            'customer_name' => $a->customer->full_name, 'address' => $a->customer->address,
            // Manually entered demo addresses are NEVER treated as verified.
            'address_verified' => false, 'is_demo' => true,
        ];
    }

    public function balanceBefore(int|string $accountId, string $date): string
    {
        $a = Account::findOrFail($accountId);
        $bal = Money::norm($a->opening_balance);
        foreach (Transaction::where('account_id', $accountId)->where('posted_at', '<', $date . ' 00:00:00')->orderBy('posted_at')->orderBy('id')->get() as $t) {
            $bal = Money::sub(Money::add($bal, $t->credit), $t->debit);
        }
        return $bal;
    }

    public function transactions(int|string $accountId, string $from, string $to): array
    {
        return Transaction::where('account_id', $accountId)
            ->whereBetween('posted_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->orderBy('posted_at')->orderBy('id')->get()
            ->map(fn ($t) => [
                'posted_at' => $t->posted_at->format('Y-m-d H:i:s'), 'channel' => $t->channel, 'type' => $t->type,
                'description' => $t->description, 'transaction_id' => $t->transaction_id,
                'credit' => Money::norm($t->credit), 'debit' => Money::norm($t->debit),
            ])->all();
    }
}
