<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_offers', function (Blueprint $table): void {
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->json('proposal_details')->nullable();
            $table->date('accepted_on')->nullable();
            $table->foreignId('accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('acceptance')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('school_offers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('client_id');
            $table->dropConstrainedForeignId('accepted_by');
            $table->dropColumn(['proposal_details', 'accepted_on', 'acceptance']);
        });
    }
};
