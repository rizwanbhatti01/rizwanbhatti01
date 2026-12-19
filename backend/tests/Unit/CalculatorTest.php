<?php

namespace Tests\Unit;

use App\Services\StatementCalculator;
use App\Support\Money;
use PHPUnit\Framework\TestCase;

class CalculatorTest extends TestCase
{
    public function test_running_balances_are_decimal_exact(): void
    {
        $tx = [];
        for ($i = 0; $i < 10; $i++) $tx[] = ['credit' => '0.10', 'debit' => '0.00'];   // floats would drift
        $tx[] = ['credit' => '0.00', 'debit' => '0.30'];
        $r = StatementCalculator::build('100.00', $tx);
        $this->assertSame('100.70', $r['closing_balance']);
        $this->assertSame('1.00', $r['total_credit']);
        $this->assertSame('0.30', $r['total_debit']);
        $this->assertSame('100.10', $r['rows'][0]['running_balance']);
    }

    public function test_negative_opening_and_overdraft(): void
    {
        $r = StatementCalculator::build('-10.00', [['credit' => '0', 'debit' => '5.50']]);
        $this->assertSame('-15.50', $r['closing_balance']);
        $this->assertSame('-15.50', Money::norm('-15.5'));
        $this->assertSame('-1,234.50', Money::format('-1234.5'));
    }

    public function test_rejects_both_credit_and_debit_and_bad_input(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        StatementCalculator::build('0', [['credit' => '1.00', 'debit' => '1.00']]);
    }

    public function test_rejects_non_numeric(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Money::norm('1e5');
    }
}
