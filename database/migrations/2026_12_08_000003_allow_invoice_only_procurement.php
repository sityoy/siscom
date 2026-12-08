<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procurement_documents', function (Blueprint $table) {
            $table->unsignedBigInteger('project_id')->nullable()->change();
        });
        Schema::table('procurement_packages', function (Blueprint $table) {
            $table->unsignedBigInteger('project_id')->nullable()->change();
            $table->foreignId('invoice_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('procurement_documents')->whereNull('project_id')->exists()
            || DB::table('procurement_packages')->whereNull('project_id')->exists()) {
            throw new LogicException('Dokumen dan paket SPJ tanpa proyek harus diamankan sebelum rollback.');
        }

        Schema::table('procurement_packages', function (Blueprint $table) {
            $table->dropForeign(['invoice_id']);
            $table->dropUnique(['invoice_id']);
            $table->dropColumn('invoice_id');
            $table->unsignedBigInteger('project_id')->nullable(false)->change();
        });
        Schema::table('procurement_documents', function (Blueprint $table) {
            $table->unsignedBigInteger('project_id')->nullable(false)->change();
        });
    }
};
