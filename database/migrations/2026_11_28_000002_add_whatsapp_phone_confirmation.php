<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('phone_email_verifications', function (Blueprint $table) {
            $table->string('channel', 20)->default('email')->after('email');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('whatsapp_opted_in_at')->nullable()->after('phone_confirmation_method');
            $table->string('whatsapp_opt_in_phone', 16)->nullable()->after('whatsapp_opted_in_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_opted_in_at', 'whatsapp_opt_in_phone']);
        });

        Schema::table('phone_email_verifications', function (Blueprint $table) {
            $table->dropColumn('channel');
        });
    }
};
