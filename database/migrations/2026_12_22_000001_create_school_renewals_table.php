<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_renewals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('portal_school_id')->index();
            $table->string('school_code', 32);
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->date('previous_until_date');
            $table->date('new_until_date');
            $table->string('modules');
            $table->text('notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('renewed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_renewals');
    }
};
