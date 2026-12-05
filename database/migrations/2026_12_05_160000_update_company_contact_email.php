<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('company_settings')
            ->whereIn(DB::raw('LOWER(TRIM(company_email))'), [
                'admin@sityoyit.com',
                'admin@sityoyitsolutions.com',
                'admin@sityoyitsoluiotns.com',
            ])
            ->update(['company_email' => 'sityoyitsolutions@gmail.com']);
    }

    public function down(): void
    {
        // The company contact can be edited from Company Settings.
    }
};
