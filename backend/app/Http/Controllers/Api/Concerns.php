<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\StatementBlocked;
use App\Services\ProductionGuard;
use App\Support\Mask;
use App\Support\Roles;

trait Concerns
{
    /** Demo data editing is impossible once production is unlocked (ledger is the source of truth). */
    protected function requireFixtureMode(): void
    {
        if (ProductionGuard::isUnlocked()) {
            throw new StatementBlocked('Manual customer/transaction editing is disabled in production mode.', 'production_readonly');
        }
    }

    protected function maskAccount(array $a, $user): array
    {
        if (!Roles::allows($user->role, 'view_sensitive')) {
            foreach (['account_number', 'iban'] as $k) if (isset($a[$k])) $a[$k] = Mask::value($a[$k]);
            if (isset($a['address'])) $a['address'] = '••••••••';
            if (isset($a['full_name'])) $a['full_name'] = Mask::value($a['full_name'], 1);
        }
        return $a;
    }
}
