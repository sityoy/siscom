<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->unsignedBigInteger('client_id')->nullable()->change();
            $table->string('manual_client_name')->nullable();
            $table->text('manual_client_address')->nullable();
            $table->string('manual_client_email')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('invoices')->whereNull('client_id')->exists()) {
            throw new RuntimeException('Hubungkan invoice tanpa client ke akun sebelum mengembalikan skema.');
        }

        Schema::table('invoices', function (Blueprint $table) {
            $table->unsignedBigInteger('client_id')->nullable(false)->change();
            $table->dropColumn(['manual_client_name', 'manual_client_address', 'manual_client_email']);
        });
    }
};
