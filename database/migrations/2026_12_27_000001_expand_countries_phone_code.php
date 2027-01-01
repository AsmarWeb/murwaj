<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('countries', function (Blueprint $table) {
            $table->string('phone_code', 10)->change();
        });
    }

    public function down(): void
    {
        // Intentionally do not shrink this column:
        // valid phone codes such as +971 require more than 3 characters.
    }
};
