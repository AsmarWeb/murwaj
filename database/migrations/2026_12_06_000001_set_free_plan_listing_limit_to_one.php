<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('plans')
            ->where('slug', 'free')
            ->where('is_free', true)
            ->where('price', 0)
            ->where('listing_limit', 5)
            ->update(['listing_limit' => 1]);
    }

    public function down(): void
    {
        // Preserve custom limits; do not restore the old default.
    }
};
