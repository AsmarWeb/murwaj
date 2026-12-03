<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone_confirmation_method', 20)
                ->nullable()
                ->after('phone_verified_at');
        });

        // Preserve the historical source for users who were already approved
        // by Twilio SMS before this email-based flow is deployed.
        DB::table('users')
            ->whereNotNull('phone_verified_at')
            ->update(['phone_confirmation_method' => 'legacy_sms']);

        Schema::create('phone_email_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('phone', 16);
            $table->string('email');
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at')->index();
            $table->timestamps();

            $table->index(['user_id', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phone_email_verifications');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('phone_confirmation_method');
        });
    }
};
