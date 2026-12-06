<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('shops', 'external_payment_url')) {
            Schema::table('shops', function (Blueprint $table) {
                $table->text('external_payment_url')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('shops', 'external_payment_url')) {
            Schema::table('shops', function (Blueprint $table) {
                $table->dropColumn('external_payment_url');
            });
        }
    }
};
