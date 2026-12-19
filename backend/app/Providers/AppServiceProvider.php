<?php

namespace App\Providers;

use App\Services\Ledger\DemoLedgerRepository;
use App\Services\Ledger\LedgerRepository;
use App\Services\Ledger\OracleLedgerRepository;
use App\Services\Pdf\DompdfEngine;
use App\Services\Pdf\PdfEngine;
use App\Services\ProductionGuard;
use App\Services\Signing\DisabledSigner;
use App\Services\Signing\HsmSigner;
use App\Services\Signing\SigningService;
use App\Services\Signing\TestSelfSignedSigner;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PdfEngine::class, fn () => match (config('bank.pdf.engine')) {
            default => new DompdfEngine(),   // add other engines here
        });
        $this->app->bind(LedgerRepository::class, fn () => ProductionGuard::isUnlocked()
            ? new OracleLedgerRepository() : new DemoLedgerRepository());
        $this->app->bind(SigningService::class, fn ($app) => match (config('bank.signing.driver')) {
            'test' => $app->make(TestSelfSignedSigner::class),
            'hsm' => new HsmSigner(),
            default => new DisabledSigner(),
        });
    }

    public function boot(): void
    {
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by($r->ip() . '|' . $r->input('email')));
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('uploads', fn (Request $r) => Limit::perMinute(20)->by($r->user()?->id ?: $r->ip()));
    }
}
