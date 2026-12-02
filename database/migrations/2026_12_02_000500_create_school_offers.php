<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_offer_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number');
        });

        Schema::create('school_offers', function (Blueprint $table) {
            $table->id();
            $table->uuid('submission_token')->unique();
            $table->string('letter_number', 80)->nullable()->unique();
            $table->string('school', 150);
            $table->date('letter_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable()->index();
            $table->longText('pdf_content')->nullable();
            $table->longText('docx_content')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_offers');
        Schema::dropIfExists('school_offer_sequences');
    }
};
