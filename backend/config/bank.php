<?php

/*
 * Bank Statement Studio configuration.
 * Production mode is LOCKED unless EVERY authorization item below is explicitly set.
 * This code never grants authorization itself; it only verifies that an operator has recorded it.
 */
return [
    'mode_requested' => env('APP_MODE', 'demo'), // demo | production

    'production' => [
        'enabled' => (bool) env('PRODUCTION_ENABLED', false),
        // Each must be a non-empty reference to a real, externally held approval record.
        'authorization' => [
            'bank_written_authorization_ref' => env('AUTH_BANK_WRITTEN_REF'),
            'it_security_approval_ref' => env('AUTH_IT_SECURITY_REF'),
            'oracle_connectivity_approval_ref' => env('AUTH_ORACLE_REF'),
            'kyc_ledger_access_approval_ref' => env('AUTH_KYC_LEDGER_REF'),
            'branding_template_approval_ref' => env('AUTH_BRANDING_REF'),
            'issuance_audit_process_ref' => env('AUTH_ISSUANCE_AUDIT_REF'),
        ],
    ],

    'analyzer' => [
        'url' => env('ANALYZER_URL', 'http://127.0.0.1:8001'),
        'token' => env('ANALYZER_TOKEN'),
        'timeout' => (int) env('ANALYZER_TIMEOUT', 60),
    ],

    'pdf' => [
        'engine' => env('PDF_ENGINE', 'dompdf'),
        'max_upload_kb' => (int) env('PDF_MAX_UPLOAD_KB', 15360),
        'font' => 'DejaVu Sans',
    ],

    // none | test (isolated, self-signed, never trusted) | hsm (future)
    'signing' => ['driver' => env('SIGNING_DRIVER', 'none')],

    // Must be an official bank-controlled domain; blank = no verification URL printed.
    'verification_base_url' => env('BANK_VERIFICATION_BASE_URL'),

    // Provenance line printed in the footer of any document NOT built from verified bank records
    // (test fixtures). Official issuance from an authorized source never carries it.
    'fixture_provenance_text' => 'Generated from TEST FIXTURE data - not issued from authorized bank records',

    'oracle' => [
        'host' => env('ORACLE_HOST'),
        'port' => env('ORACLE_PORT', 1521),
        'service_name' => env('ORACLE_SERVICE_NAME'),
        'username' => env('ORACLE_USERNAME'),
        'password' => env('ORACLE_PASSWORD'),
        'ledger_view' => env('ORACLE_LEDGER_VIEW', 'V_STMT_LEDGER'),
        'kyc_view' => env('ORACLE_KYC_VIEW', 'V_STMT_KYC'),
    ],
];
