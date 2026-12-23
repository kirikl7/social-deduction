<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('email')->unique();
            $t->string('password');
            $t->string('role', 10)->default('USER');
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id();
            $t->morphs('tokenable');
            $t->text('name');
            $t->string('token', 64)->unique();
            $t->text('abilities')->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable()->index();
            $t->timestamps();
        });
        Schema::create('legal_sources', function (Blueprint $t) {
            $t->id();
            $t->string('code', 80)->unique();
            $t->string('title', 400);
            $t->text('url');
            $t->text('description');
            $t->date('checked_on');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('tax_periods', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year')->unique();
            $t->string('name', 100);
            $t->boolean('active')->default(true);
            $t->foreignId('legal_source_id')->constrained()->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('tax_brackets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tax_period_id')->constrained()->cascadeOnDelete();
            $t->decimal('lower_bound', 14, 2);
            $t->decimal('upper_bound', 14, 2)->nullable();
            $t->unsignedSmallInteger('rate_bps');
            $t->unique(['tax_period_id', 'lower_bound']);
            $t->timestamps();
        });
        Schema::create('deduction_types', function (Blueprint $t) {
            $t->id();
            $t->string('code', 80)->unique();
            $t->string('name');
            $t->text('description');
            $t->json('form_schema');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('limit_groups', function (Blueprint $t) {
            $t->id();
            $t->string('code', 80);
            $t->string('name');
            $t->string('method', 30);
            $t->decimal('amount', 14, 2)->nullable();
            $t->unsignedSmallInteger('percentage_bps')->nullable();
            $t->unsignedSmallInteger('start_year');
            $t->unsignedSmallInteger('end_year');
            $t->boolean('active')->default(true);
            $t->foreignId('legal_source_id')->constrained()->restrictOnDelete();
            $t->unique(['code', 'start_year']);
            $t->index(['start_year', 'end_year', 'active']);
            $t->timestamps();
        });
        Schema::create('deduction_rules', function (Blueprint $t) {
            $t->id();
            $t->string('code', 80)->unique();
            $t->foreignId('deduction_type_id')->constrained()->restrictOnDelete();
            $t->foreignId('limit_group_id')->constrained()->restrictOnDelete();
            $t->foreignId('legal_source_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->text('description');
            $t->json('recipients');
            $t->json('conditions');
            $t->unsignedSmallInteger('start_year');
            $t->unsignedSmallInteger('end_year');
            $t->boolean('active')->default(true);
            $t->index(['deduction_type_id', 'start_year', 'end_year', 'active'], 'rule_lookup');
            $t->timestamps();
        });
        Schema::create('required_documents', function (Blueprint $t) {
            $t->id();
            $t->string('code', 80)->unique();
            $t->string('name');
            $t->text('description');
            $t->boolean('active')->default(true);
            $t->foreignId('legal_source_id')->constrained()->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('deduction_type_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('deduction_type_id')->constrained()->cascadeOnDelete();
            $t->foreignId('required_document_id')->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('start_year');
            $t->unsignedSmallInteger('end_year');
            $t->json('conditions');
            $t->unique(['deduction_type_id', 'required_document_id', 'start_year'], 'document_mapping');
            $t->timestamps();
        });
        Schema::create('information_articles', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 100)->unique();
            $t->string('title');
            $t->text('body');
            $t->boolean('active')->default(true);
            $t->foreignId('legal_source_id')->constrained()->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('tax_cases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('tax_period_id')->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('year');
            $t->string('title', 150);
            $t->json('profile');
            $t->index(['user_id', 'created_at']);
            $t->timestamps();
        });
        Schema::create('expense_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tax_case_id')->constrained()->cascadeOnDelete();
            $t->foreignId('deduction_type_id')->constrained()->restrictOnDelete();
            $t->decimal('amount', 14, 2);
            $t->date('expense_date')->nullable();
            $t->string('recipient', 40);
            $t->string('recipient_key', 80)->nullable();
            $t->json('params');
            $t->timestamps();
        });
        Schema::create('case_results', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tax_case_id')->unique()->constrained()->cascadeOnDelete();
            $t->json('snapshot');
            $t->timestamps();
        });
        Schema::create('case_document_checklist', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tax_case_id')->constrained()->cascadeOnDelete();
            $t->foreignId('required_document_id')->constrained()->restrictOnDelete();
            $t->json('snapshot');
            $t->boolean('completed')->default(false);
            $t->unique(['tax_case_id', 'required_document_id']);
            $t->timestamps();
        });
        Schema::create('admin_audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('entity', 80);
            $t->unsignedBigInteger('entity_id');
            $t->string('action', 30);
            $t->json('before')->nullable();
            $t->json('after')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        foreach (['admin_audit_logs', 'case_document_checklist', 'case_results', 'expense_entries', 'tax_cases',
            'information_articles', 'deduction_type_documents', 'required_documents', 'deduction_rules',
            'limit_groups', 'deduction_types', 'tax_brackets', 'tax_periods', 'legal_sources',
            'personal_access_tokens', 'password_reset_tokens', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
