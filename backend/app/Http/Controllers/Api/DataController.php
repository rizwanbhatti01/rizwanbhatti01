<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Transaction;
use App\Services\AuditLogger;
use App\Services\StatementCalculator;
use Illuminate\Http\Request;


/** Fixture customers/accounts/transactions (never bank records). */
class DataController extends Controller
{
    use Concerns;

    public function customers(Request $r)
    {
        return Customer::with('accounts')->orderBy('id')->get()->map(function ($c) use ($r) {
            $a = $this->maskAccount($c->toArray(), $r->user());
            $a['accounts'] = collect($c->accounts)->map(fn ($x) => $this->maskAccount($x->toArray(), $r->user()))->all();
            return $a;
        });
    }

    public function storeCustomer(Request $r)
    {
        $this->requireFixtureMode();
        $d = $r->validate(['full_name' => 'required|string|max:120', 'address' => 'nullable|string|max:500']);
        // address_verified is never settable from the API.
        $c = Customer::create($d + ['address_verified' => false, 'kyc_status' => 'fixture', 'is_demo' => true]);
        AuditLogger::log('customer.created', 'customer', $c->id);
        return response()->json($c, 201);
    }

    public function updateCustomer(Request $r, Customer $customer)
    {
        $this->requireFixtureMode();
        $customer->update($r->validate(['full_name' => 'sometimes|string|max:120', 'address' => 'nullable|string|max:500']));
        AuditLogger::log('customer.updated', 'customer', $customer->id);
        return $customer;
    }

    public function destroyCustomer(Customer $customer)
    {
        $this->requireFixtureMode();
        $customer->delete();
        AuditLogger::log('customer.deleted', 'customer', $customer->id);
        return response()->noContent();
    }

    public function storeAccount(Request $r)
    {
        $this->requireFixtureMode();
        $d = $r->validate([
            'customer_id' => 'required|exists:customers,id', 'account_number' => 'required|string|max:40|unique:accounts',
            'iban' => 'nullable|string|max:40', 'account_type' => 'required|string|max:60',
            'currency' => 'required|string|size:3', 'opening_balance' => ['required', 'regex:/^-?\d{1,16}(\.\d{1,2})?$/'],
        ]);
        $a = Account::create($d);
        AuditLogger::log('account.created', 'account', $a->id);
        return response()->json($a, 201);
    }

    public function updateAccount(Request $r, Account $account)
    {
        $this->requireFixtureMode();
        $account->update($r->validate([
            'iban' => 'nullable|string|max:40', 'account_type' => 'sometimes|string|max:60',
            'currency' => 'sometimes|string|size:3', 'opening_balance' => ['sometimes', 'regex:/^-?\d{1,16}(\.\d{1,2})?$/'],
        ]));
        AuditLogger::log('account.updated', 'account', $account->id);
        return $account;
    }

    public function transactions(Account $account)
    {
        $calc = StatementCalculator::build($account->opening_balance,
            $account->transactions()->orderBy('posted_at')->orderBy('id')->get()
                ->map(fn ($t) => $t->toArray() + ['posted_at' => $t->posted_at->format('Y-m-d H:i:s')])->all());
        return ['opening_balance' => $calc['opening_balance'], 'closing_balance' => $calc['closing_balance'], 'rows' => $calc['rows']];
    }

    private function txRules(): array
    {
        return [
            'posted_at' => 'required|date', 'channel' => 'required|string|max:40', 'type' => 'required|string|max:40',
            'description' => 'required|string|max:200',
            'credit' => ['nullable', 'regex:/^\d{1,16}(\.\d{1,2})?$/'], 'debit' => ['nullable', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
        ];
    }

    private function amounts(array $d): array
    {
        $d['credit'] = $d['credit'] ?? '0'; $d['debit'] = $d['debit'] ?? '0';
        if (bccomp($d['credit'], '0', 2) > 0 && bccomp($d['debit'], '0', 2) > 0) {
            abort(422, 'A transaction cannot have both credit and debit.');
        }
        if (bccomp($d['credit'], '0', 2) === 0 && bccomp($d['debit'], '0', 2) === 0) {
            abort(422, 'Enter a credit or a debit amount.');
        }
        return $d;
    }

    public function storeTransaction(Request $r, Account $account)
    {
        $this->requireFixtureMode();
        $d = $this->amounts($r->validate($this->txRules() + ['transaction_id' => 'nullable|string|max:40|unique:transactions']));
        $d['transaction_id'] ??= 'FX' . strtoupper(bin2hex(random_bytes(5)));
        $t = $account->transactions()->create($d);
        AuditLogger::log('transaction.created', 'transaction', $t->id);
        return response()->json($t, 201);
    }

    public function updateTransaction(Request $r, Transaction $transaction)
    {
        $this->requireFixtureMode();
        $d = $this->amounts($r->validate($this->txRules()));
        $transaction->update($d);
        AuditLogger::log('transaction.updated', 'transaction', $transaction->id);
        return $transaction;
    }

    public function destroyTransaction(Transaction $transaction)
    {
        $this->requireFixtureMode();
        $transaction->delete();
        AuditLogger::log('transaction.deleted', 'transaction', $transaction->id);
        return response()->noContent();
    }
}
