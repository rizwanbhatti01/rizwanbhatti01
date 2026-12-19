<?php

namespace App\Services;

/**
 * Decides whether production issuance is unlocked. Locked by default.
 * It only checks that an operator has RECORDED references to real approvals; it cannot and does not grant authorization.
 */
class ProductionGuard
{
    public static function missingAuthorizations(): array
    {
        return array_keys(array_filter(config('bank.production.authorization'), fn ($v) => blank($v)));
    }

    public static function isUnlocked(): bool
    {
        return config('bank.mode_requested') === 'production'
            && config('bank.production.enabled') === true
            && self::missingAuthorizations() === [];
    }

    public static function label(): string
    {
        if (self::isUnlocked()) return 'PRODUCTION';
        return config('bank.mode_requested') === 'production' ? 'PRODUCTION LOCKED' : 'LOCAL DEMO';
    }

    public static function status(): array
    {
        return [
            'label' => self::label(),
            'production_unlocked' => self::isUnlocked(),
            'requested_mode' => config('bank.mode_requested'),
            'production_enabled_flag' => config('bank.production.enabled'),
            'missing_authorizations' => self::missingAuthorizations(),
            'fixture_provenance_text' => self::isUnlocked() ? null : config('bank.fixture_provenance_text'),
        ];
    }
}
