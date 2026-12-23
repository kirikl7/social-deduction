<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    private array $tables = ['deduction_types', 'deduction_rules', 'limit_groups', 'required_documents', 'deduction_type_documents', 'legal_sources', 'information_articles', 'tax_periods'];
    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->unsignedBigInteger('revision')->default(1));
        }
    }
    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('revision'));
        }
    }
};
