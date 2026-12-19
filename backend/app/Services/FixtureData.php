<?php

namespace App\Services;

/** Clearly fictional TEST FIXTURES (never bank records). Used by seeders, previews and tests. */
class FixtureData
{
    public static function sample(int $n = 40): array
    {
        $tx = [];
        $channels = ['ATM', 'Online', 'Branch', 'POS', 'Transfer'];
        for ($i = 1; $i <= $n; $i++) {
            $credit = $i % 4 === 0;
            $tx[] = [
                'posted_at' => sprintf('2026-03-%02d %02d:%02d:00', 1 + intdiv($i * 28, $n + 1), 8 + $i % 10, ($i * 7) % 60),
                'channel' => $channels[$i % 5], 'type' => $credit ? 'Credit' : 'Debit',
                'description' => $credit ? "Fixture salary deposit #$i" : "Fixture purchase #$i – Café Zoë & Söhne",
                'transaction_id' => sprintf('FX%08d', $i),
                'credit' => $credit ? number_format(500 + $i * 13.37, 2, '.', '') : '0.00',
                'debit' => $credit ? '0.00' : number_format(12.5 + $i * 1.11, 2, '.', ''),
            ];
        }
        return [
            'account' => [
                'account_id' => 0, 'account_number' => 'FX-0000-0001', 'iban' => 'XX00FIXTURE0000000001',
                'account_type' => 'Current Account', 'currency' => 'USD', 'opening_balance' => '1000.00',
                'customer_name' => 'Alex Example', 'is_demo' => true, 'address_verified' => false,
                'address' => 'Flat 4B, Imaginary Apartments, 12 Fictional Lane, Exampleville, Testland 00000',
            ],
            'transactions' => $tx, 'period' => ['2026-03-01', '2026-03-31'],
        ];
    }
}
