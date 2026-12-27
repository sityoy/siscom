<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_proposal_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('school_proposal_letters', function (Blueprint $table) {
            $table->id();
            $table->uuid('proposal_token');
            $table->char('payload_hash', 64);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('sequence');
            $table->string('letter_number', 80)->unique();
            $table->timestamps();

            $table->unique(['proposal_token', 'payload_hash']);
            $table->unique(['year', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_proposal_letters');
        Schema::dropIfExists('school_proposal_sequences');
    }
};
