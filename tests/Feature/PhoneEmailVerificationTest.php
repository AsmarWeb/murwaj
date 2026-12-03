<?php

namespace Tests\Feature;

use App\Mail\PhoneEmailVerificationCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PhoneEmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_email_cannot_request_phone_contact_confirmation(): void
    {
        Mail::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->post(route('phone.send'), ['phone' => '+971501234567'])
            ->assertRedirect(route('verification.notice'));

        Mail::assertNothingSent();
        $this->assertDatabaseMissing('phone_email_verifications', ['user_id' => $user->id]);
        $this->assertNull($user->fresh()->phone);
    }

    public function test_verified_email_receives_a_hashed_single_use_code_and_confirms_contact_details(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $code = null;

        $this->actingAs($user)
            ->post(route('phone.send'), ['phone' => '+971501234567'])
            ->assertRedirect()
            ->assertSessionHas('codeSent', true);

        Mail::assertSent(PhoneEmailVerificationCodeMail::class, function (PhoneEmailVerificationCodeMail $mail) use ($user, &$code): bool {
            $code = $mail->code;

            return $mail->hasTo($user->email) && $mail->phone === '+971501234567';
        });

        $this->assertIsString($code);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $record = DB::table('phone_email_verifications')->where('user_id', $user->id)->first();
        $this->assertNotNull($record);
        $this->assertTrue(Hash::check($code, $record->code_hash));
        $this->assertSame('+971501234567', $user->fresh()->phone);
        $this->assertNull($user->fresh()->phone_verified_at);

        $this->post(route('phone.check'), ['code' => $code])
            ->assertRedirect(route('profile.show'));

        $this->assertNotNull($user->fresh()->phone_verified_at);
        $this->assertSame('email', $user->fresh()->phone_confirmation_method);
        $this->assertDatabaseMissing('phone_email_verifications', ['user_id' => $user->id]);

        // The same code cannot be replayed after successful confirmation.
        $this->post(route('phone.check'), ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_wrong_codes_consume_attempts_and_remove_the_challenge_after_five_failures(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('phone.send'), ['phone' => '+971501234567'])->assertRedirect();

        $validCode = null;
        Mail::assertSent(PhoneEmailVerificationCodeMail::class, function (PhoneEmailVerificationCodeMail $mail) use (&$validCode): bool {
            $validCode = $mail->code;

            return true;
        });
        $wrongCode = $validCode === '000000' ? '000001' : '000000';

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('phone.check'), ['code' => $wrongCode])
                ->assertSessionHasErrors('code');
        }

        $this->assertDatabaseMissing('phone_email_verifications', ['user_id' => $user->id]);
        $this->assertNull($user->fresh()->phone_verified_at);
    }

    public function test_expired_code_is_rejected(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('phone.send'), ['phone' => '+971501234567'])->assertRedirect();

        DB::table('phone_email_verifications')
            ->where('user_id', $user->id)
            ->update(['expires_at' => now()->subMinute()]);

        $this->post(route('phone.check'), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertDatabaseMissing('phone_email_verifications', ['user_id' => $user->id]);
    }
}
