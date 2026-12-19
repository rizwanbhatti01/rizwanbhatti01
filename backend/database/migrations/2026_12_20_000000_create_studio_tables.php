<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('branding_settings', function (Blueprint $t) {
            $t->id();
            $t->string('bank_name');
            $t->string('logo_path')->nullable();
            $t->string('primary_color', 9)->default('#0B3C5D');
            $t->string('secondary_color', 9)->default('#328CC1');
            $t->string('background_color', 9)->default('#FFFFFF');
            $t->text('address')->nullable();
            $t->string('website')->nullable();
            $t->string('support_email')->nullable();
            $t->string('support_phone')->nullable();
            $t->text('footer_text')->nullable();
            $t->text('disclaimer')->nullable();
            $t->json('layout')->nullable();
            $t->boolean('authorized_branding')->default(false);
            $t->timestamps();
        });

        // KYC / customer module. address_verified may only be set by a verified source (KYC feed), never by the UI.
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('full_name');
            $t->text('address')->nullable();
            $t->boolean('address_verified')->default(false);
            $t->string('kyc_status')->default('demo');
            $t->boolean('is_demo')->default(true);
            $t->timestamps();
        });

        Schema::create('accounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->string('account_number')->unique();
            $t->string('iban')->nullable();
            $t->string('account_type');
            $t->string('currency', 3)->default('USD');
            $t->decimal('opening_balance', 18, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('account_id')->constrained()->cascadeOnDelete();
            $t->dateTime('posted_at');
            $t->string('channel');
            $t->string('type');
            $t->string('description');
            $t->string('transaction_id')->unique();
            $t->decimal('credit', 18, 2)->default(0);
            $t->decimal('debit', 18, 2)->default(0);
            $t->timestamps();
            $t->index(['account_id', 'posted_at']);
        });

        Schema::create('statements', function (Blueprint $t) {
            $t->id();
            $t->string('reference')->unique();
            $t->foreignId('account_id')->constrained();
            $t->foreignId('generated_by')->constrained('users');
            $t->date('period_start');
            $t->date('period_end');
            $t->date('issue_date');
            $t->boolean('is_demo')->default(true);
            $t->string('status')->default('issued');      // issued | revoked
            $t->timestamp('revoked_at')->nullable();
            $t->string('revoke_reason')->nullable();
            $t->string('path');
            $t->string('sha256', 64);
            $t->boolean('signed')->default(false);
            $t->string('signing_note')->nullable();
            $t->decimal('opening_balance', 18, 2);
            $t->decimal('closing_balance', 18, 2);
            $t->timestamps();
        });

        Schema::create('pdf_analyses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('filename');
            $t->string('sha256', 64);
            $t->unsignedBigInteger('size_bytes');
            $t->string('signature_status')->nullable();
            $t->boolean('technical_ok')->default(true);
            $t->json('result');
            $t->timestamps();
        });

        Schema::create('qa_templates', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('baseline_path')->nullable();
            $t->json('spec');
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });

        Schema::create('qa_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('template_id')->nullable()->constrained('qa_templates')->nullOnDelete();
            $t->string('candidate_name');
            $t->boolean('passed');
            $t->json('result');
            $t->timestamps();
        });

        // Append-only, hash-chained audit trail.
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable();
            $t->string('action');
            $t->string('entity')->nullable();
            $t->string('entity_id')->nullable();
            $t->json('meta')->nullable();
            $t->string('ip', 64)->nullable();
            $t->string('prev_hash', 64)->nullable();
            $t->string('hash', 64);
            $t->timestamp('created_at');
        });

        // Append-only enforcement at DB level (SQLite here; use equivalent Oracle/PostgreSQL triggers in production).
        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared("CREATE TRIGGER audit_logs_no_update BEFORE UPDATE ON audit_logs BEGIN SELECT RAISE(ABORT, 'audit_logs is append-only'); END");
            DB::unprepared("CREATE TRIGGER audit_logs_no_delete BEFORE DELETE ON audit_logs BEGIN SELECT RAISE(ABORT, 'audit_logs is append-only'); END");
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_no_update');
        DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_no_delete');
        foreach (['audit_logs','qa_reports','qa_templates','pdf_analyses','statements','transactions','accounts','customers','branding_settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
