<?php

namespace App\Support;

/** Role → ability matrix (single source of truth for RBAC). */
final class Roles
{
    public const SUPER_ADMIN = 'super_admin';
    public const ADMIN = 'administrator';
    public const DEVELOPER = 'developer';
    public const AUDITOR = 'auditor';
    public const READ_ONLY = 'read_only';

    public const ALL = [self::SUPER_ADMIN, self::ADMIN, self::DEVELOPER, self::AUDITOR, self::READ_ONLY];

    private const MATRIX = [
        self::SUPER_ADMIN => ['*'],
        self::ADMIN => ['view', 'view_sensitive', 'manage_users', 'view_audit', 'edit_branding', 'manage_demo_data',
            'generate', 'download', 'analyze', 'qa', 'sign_test', 'view_settings', 'revoke'],
        self::DEVELOPER => ['view', 'view_sensitive', 'edit_branding', 'manage_demo_data', 'generate', 'download',
            'analyze', 'qa', 'sign_test', 'view_settings'],
        self::AUDITOR => ['view', 'view_audit', 'download', 'view_settings'],
        self::READ_ONLY => ['view'],
    ];

    public static function allows(?string $role, string $ability): bool
    {
        $set = self::MATRIX[$role] ?? [];
        return in_array('*', $set, true) || in_array($ability, $set, true);
    }

    public static function abilities(?string $role): array
    {
        return self::MATRIX[$role] ?? [];
    }
}
