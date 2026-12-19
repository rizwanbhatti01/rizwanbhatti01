<?php

namespace Database\Seeders;

use App\Models\{Account, BrandingSetting, Customer, User};
use App\Services\FixtureData;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Local development accounts. CHANGE/REMOVE for any shared environment.
        foreach ([['Super Admin', 'super@studio.test', 'super_admin'], ['Administrator', 'admin@studio.test', 'administrator'],
            ['Developer', 'dev@studio.test', 'developer'], ['Auditor', 'auditor@studio.test', 'auditor'],
            ['Read Only', 'viewer@studio.test', 'read_only']] as [$n, $e, $r]) {
            User::updateOrCreate(['email' => $e], ['name' => $n, 'password' => 'ChangeMe-Local-123', 'role' => $r, 'active' => true]);
        }
        BrandingSetting::current();

        $s = FixtureData::sample();
        $c = Customer::create(['full_name' => 'Alex Example', 'address' => $s['account']['address'], 'kyc_status' => 'fixture', 'is_demo' => true]);
        $a = Account::create(['customer_id' => $c->id, 'account_number' => $s['account']['account_number'], 'iban' => $s['account']['iban'],
            'account_type' => 'Current Account', 'currency' => 'USD', 'opening_balance' => '1000.00']);
        foreach ($s['transactions'] as $t) $a->transactions()->create($t);

        $c2 = Customer::create(['full_name' => 'Zoë Müller-Łukasiewicz', 'address' => null, 'kyc_status' => 'fixture', 'is_demo' => true]);
        Account::create(['customer_id' => $c2->id, 'account_number' => 'FX-0000-0002', 'iban' => 'XX00FIXTURE0000000002',
            'account_type' => 'Savings Account', 'currency' => 'EUR', 'opening_balance' => '250.00']);
    }
}
