<?php

namespace Tests\Feature;

use App\Models\{Account, User};
use App\Services\AuditLogger;
use App\Services\Ledger\DemoLedgerRepository;
use App\Services\ProductionGuard;
use App\Services\Signing\DisabledSigner;
use App\Services\Signing\SigningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    private function as(string $email): static
    {
        Sanctum::actingAs(User::where('email', $email)->first());
        return $this;
    }

    private function body(string $email, array $extra = []): array
    {
        return array_merge(['account_id' => Account::where('account_number', 'FX-0000-0001')->value('id'),
            'period_start' => '2026-03-01', 'period_end' => '2026-03-31'], $extra);
    }

    public function test_generates_multipage_pdf_with_embedded_unicode_font_and_no_watermark(): void
    {
        $res = $this->as('dev@studio.test')->postJson('/api/statements', $this->body('dev'))->assertCreated();
        $pdf = Storage::disk('local')->get($res->json('path'));
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringContainsString('/FontFile2', $pdf);                       // embedded TrueType font
        $this->assertGreaterThan(1, preg_match_all('/\/Type\s*\/Page[^s]/', $pdf));   // pages
        $this->assertSame(hash('sha256', $pdf), $res->json('sha256'));
        $this->assertStringNotContainsString('NOT AN OFFICIAL', $pdf);
        $this->assertTrue($res->json('is_demo'));                                   // internally tagged as fixture
    }

    public function test_missing_address_blocks_issuance(): void
    {
        $id = Account::where('account_number', 'FX-0000-0002')->value('id');
        $this->as('dev@studio.test')->postJson('/api/statements', ['account_id' => $id, 'period_start' => '2026-03-01', 'period_end' => '2026-03-31'])
            ->assertStatus(422)->assertJsonPath('reason', 'address_missing');
    }

    public function test_unverified_address_blocks_official_source(): void
    {
        $acc = (new DemoLedgerRepository())->account(1);
        $acc['is_demo'] = false; $acc['address_verified'] = false;
        $this->expectException(\App\Exceptions\StatementBlocked::class);
        \App\Services\StatementService::assertIssuable($acc);
    }

    public function test_production_is_locked_by_default_and_needs_all_authorizations(): void
    {
        $this->assertFalse(ProductionGuard::isUnlocked());
        config(['bank.mode_requested' => 'production', 'bank.production.enabled' => true]);
        $this->assertFalse(ProductionGuard::isUnlocked());
        $this->assertSame('PRODUCTION LOCKED', ProductionGuard::label());
        $this->assertNotEmpty(ProductionGuard::missingAuthorizations());
    }

    public function test_balances_in_api_match_ledger(): void
    {
        $id = Account::where('account_number', 'FX-0000-0001')->value('id');
        $r = $this->as('viewer@studio.test')->getJson("/api/accounts/$id/transactions")->assertOk();
        $rows = $r->json('rows');
        $this->assertSame($r->json('closing_balance'), end($rows)['running_balance']);
    }

    public function test_rbac(): void
    {
        $this->as('viewer@studio.test')->postJson('/api/statements', $this->body('v'))->assertForbidden();
        $this->as('viewer@studio.test')->getJson('/api/audit')->assertForbidden();
        $this->as('dev@studio.test')->getJson('/api/users')->assertForbidden();
        $this->as('admin@studio.test')->getJson('/api/users')->assertOk();
        $this->as('auditor@studio.test')->getJson('/api/audit')->assertOk();
    }

    public function test_sensitive_data_is_masked_for_auditor(): void
    {
        $r = $this->as('auditor@studio.test')->getJson('/api/customers')->assertOk();
        $this->assertStringContainsString('•', $r->json('0.accounts.0.account_number'));
        $this->assertStringNotContainsString('FX-0000', $r->json('0.accounts.0.account_number'));
    }

    public function test_address_verified_cannot_be_set_via_api(): void
    {
        $r = $this->as('dev@studio.test')->postJson('/api/customers', ['full_name' => 'X', 'address' => 'Y', 'address_verified' => true])->assertCreated();
        $this->assertFalse($r->json('address_verified'));
    }

    public function test_unauthenticated_is_rejected_and_login_works(): void
    {
        $this->getJson('/api/dashboard')->assertUnauthorized();
        $this->postJson('/api/auth/login', ['email' => 'dev@studio.test', 'password' => 'wrong'])->assertUnauthorized();
        $this->postJson('/api/auth/login', ['email' => 'dev@studio.test', 'password' => 'ChangeMe-Local-123'])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_download_is_audited_and_private(): void
    {
        $id = $this->as('dev@studio.test')->postJson('/api/statements', $this->body('d'))->json('id');
        $this->get("/api/statements/$id/file")->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertDatabaseHas('audit_logs', ['action' => 'statement.downloaded']);
        $this->assertTrue(AuditLogger::chainIntact());
    }

    public function test_signing_is_disabled_by_default(): void
    {
        $this->assertInstanceOf(DisabledSigner::class, app(SigningService::class));
        $id = $this->as('dev@studio.test')->postJson('/api/statements', $this->body('d'))->json('id');
        $this->postJson("/api/statements/$id/sign-test")->assertStatus(409);
    }

    public function test_public_verification_leaks_no_customer_data(): void
    {
        $ref = $this->as('dev@studio.test')->postJson('/api/statements', $this->body('d'))->json('reference');
        $r = $this->getJson("/api/verify/$ref")->assertOk();
        $this->assertSame('test_fixture', $r->json('result'));
        $this->assertStringNotContainsString('Alex', $r->getContent());
    }

    public function test_logo_upload_rejects_non_images(): void
    {
        $f = \Illuminate\Http\UploadedFile::fake()->createWithContent('x.png', '<?php echo 1;');
        $this->as('dev@studio.test')->post('/api/branding/logo', ['logo' => $f], ['Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_revocation_flow_and_permissions(): void
    {
        $id = $this->as('dev@studio.test')->postJson('/api/statements', $this->body('d'))->json('id');
        $this->postJson("/api/statements/$id/revoke", ['reason' => 'issued in error'])->assertForbidden();
        $ref = \App\Models\Statement::find($id)->reference;
        $this->as('admin@studio.test')->postJson("/api/statements/$id/revoke", ['reason' => 'issued in error'])->assertOk()->assertJsonPath('status', 'revoked');
        $this->postJson("/api/statements/$id/revoke", ['reason' => 'issued in error'])->assertStatus(409);
        $this->getJson("/api/verify/$ref")->assertJsonPath('result', 'revoked');
        $this->assertDatabaseHas('audit_logs', ['action' => 'statement.revoked']);
    }

    public function test_audit_log_is_append_only_in_database(): void
    {
        \App\Services\AuditLogger::log('test.event');
        $this->expectException(\Illuminate\Database\QueryException::class);
        \Illuminate\Support\Facades\DB::table('audit_logs')->update(['action' => 'tampered']);
    }
}
