<?php

namespace App\Services;

use App\Exceptions\StatementBlocked;
use App\Models\BrandingSetting;
use App\Models\Statement;
use App\Models\User;
use App\Services\Ledger\LedgerRepository;
use App\Services\Pdf\StatementRenderer;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StatementService
{
    public function __construct(private LedgerRepository $ledger, private StatementRenderer $renderer) {}

    /** Policy checks shared by every issuance path. */
    public static function assertIssuable(array $account): void
    {
        if (blank(trim((string) ($account['address'] ?? '')))) {
            throw new StatementBlocked('Statement blocked: no residential address on record for this customer.', 'address_missing');
        }
        if (!$account['is_demo'] && !$account['address_verified']) {
            throw new StatementBlocked('Official statement blocked: the customer address is not verified in KYC records.', 'address_unverified');
        }
        if (!$account['is_demo'] && !ProductionGuard::isUnlocked()) {
            throw new StatementBlocked('Official issuance is locked until bank authorization is recorded.', 'production_locked');
        }
    }

    public function build(int|string $accountId, string $start, string $end, string $issue): array
    {
        if ($end < $start) throw new StatementBlocked('Statement end date is before the start date.', 'bad_period');
        $acc = $this->ledger->account($accountId) ?? throw new StatementBlocked('Account not found.', 'not_found');
        self::assertIssuable($acc);
        $opening = $this->ledger->balanceBefore($accountId, $start);
        $calc = StatementCalculator::build($opening, $this->ledger->transactions($accountId, $start, $end));
        return [$acc, $calc];
    }

    public function generate(User $user, int|string $accountId, string $start, string $end, ?string $issue = null): Statement
    {
        $issue ??= now()->toDateString();
        [$acc, $calc] = $this->build($accountId, $start, $end, $issue);
        $fixture = (bool) $acc['is_demo'];
        $ref = 'BSS-' . ($fixture ? 'FX-' : '') . now()->format('Ymd') . '-' . strtoupper(Str::random(8));

        $meta = ['reference' => $ref, 'period_start' => $start, 'period_end' => $end, 'issue_date' => $issue,
            'fixture' => $fixture,
            'verify_url' => (!$fixture && config('bank.verification_base_url'))
                ? rtrim(config('bank.verification_base_url'), '/') . '/' . $ref : null];
        $pdf = $this->renderer->render(BrandingSetting::current()->toArray(), $acc, $calc, $meta);

        $path = 'statements/' . $ref . '.pdf';
        Storage::disk('local')->put($path, $pdf);
        $s = Statement::create([
            'reference' => $ref, 'account_id' => $acc['account_id'], 'generated_by' => $user->id,
            'period_start' => $start, 'period_end' => $end, 'issue_date' => $issue, 'is_demo' => $fixture,
            'path' => $path, 'sha256' => hash('sha256', $pdf),
            'opening_balance' => $calc['opening_balance'], 'closing_balance' => $calc['closing_balance'],
        ]);
        AuditLogger::log('statement.generated', 'statement', $s->id, ['reference' => $ref, 'source' => $fixture ? 'fixture' : 'bank_ledger']);
        return $s;
    }

    /** Live preview with unsaved branding and fixture sample data. Writes nothing. */
    public function preview(array $branding): string
    {
        $sample = FixtureData::sample();
        $calc = StatementCalculator::build($sample['account']['opening_balance'], $sample['transactions']);
        $meta = ['reference' => 'PREVIEW', 'period_start' => $sample['period'][0], 'period_end' => $sample['period'][1],
            'issue_date' => now()->toDateString(), 'fixture' => true, 'verify_url' => null];
        return $this->renderer->render($branding + BrandingSetting::current()->toArray(), $sample['account'], $calc, $meta);
    }
}
