<?php

namespace App\Services;

use App\Support\Money;

/**
 * Pure, decimal-safe statement math. Opening balance is supplied by the ledger repository
 * (the bank's approved accounting rule); this class only derives running/closing balances and totals.
 */
class StatementCalculator
{
    public static function build(string $opening, array $transactions): array
    {
        $bal = Money::norm($opening);
        $totalCredit = $totalDebit = '0.00';
        $rows = [];
        foreach ($transactions as $t) {
            $credit = Money::norm($t['credit'] ?? 0);
            $debit = Money::norm($t['debit'] ?? 0);
            if (Money::cmp($credit, '0') < 0 || Money::cmp($debit, '0') < 0) {
                throw new \InvalidArgumentException('Negative credit/debit amounts are not allowed.');
            }
            if (Money::cmp($credit, '0') > 0 && Money::cmp($debit, '0') > 0) {
                throw new \InvalidArgumentException('A transaction cannot have both credit and debit.');
            }
            $bal = Money::sub(Money::add($bal, $credit), $debit);
            $totalCredit = Money::add($totalCredit, $credit);
            $totalDebit = Money::add($totalDebit, $debit);
            $rows[] = array_merge($t, ['credit' => $credit, 'debit' => $debit, 'running_balance' => $bal]);
        }
        return ['opening_balance' => Money::norm($opening), 'closing_balance' => $bal,
            'total_credit' => $totalCredit, 'total_debit' => $totalDebit, 'rows' => $rows];
    }
}
