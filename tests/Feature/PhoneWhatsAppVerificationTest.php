<?php

namespace Tests\Feature;

use App\Mail\PhoneEmailVerificationCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PhoneWhatsAppVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function enableWhatsApp(): void
    {
        config([
            'services.whatsapp.cloud_api_enabled' => true,
            'services.whatsapp.graph_version' => 'v27.0',
            'services.whatsapp.phone_number_id' => '123456789012345',
            'services.whatsapp.access_token' => 'test-access-token-not-real',
            'services.whatsapp.auth_template' => 'murwaj_phone_verification',
            'services.whatsapp.auth_template_language' => 'en_US',
        ]);
    }

    public function test_explicit_whatsapp_opt_in_sends_template_and_persists_whatsapp_as_confirmation_method(): void
    {
        $this->enableWhatsApp();
        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.test-message']],
            ], 200),
        ]);
        Mail::fake();

        $user = User::factory()->create();
        $this->actingAs($user)
            ->post(route('phone.send'), [
                'phone' => '+971501234567',
                'whatsapp_consent' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('codeSent', true)
            ->assertSessionHas('codeChannel', 'whatsapp');

        $code = null;
        Http::assertSent(function (HttpRequest $request) use (&$code): bool {
            $payload = $request->data();
            $bodyCode = data_get($payload, 'template.components.0.parameters.0.text');
            $buttonCode = data_get($payload, 'template.components.1.parameters.0.text');
            $code = $bodyCode;

            return $request->method() === 'POST'
                && str_contains($request->url(), '/v27.0/123456789012345/messages')
                && data_get($payload, 'messaging_product') === 'whatsapp'
                && data_get($payload, 'to') === '971501234567'
                && data_get($payload, 'template.name') === 'murwaj_phone_verification'
                && data_get($payload, 'template.components.1.sub_type') === 'url'
                && is_string($bodyCode)
                && preg_match('/^\d{6}$/', $bodyCode) === 1
                && $bodyCode === $buttonCode;
        });

        Mail::assertNothingSent();
        $this->assertIsString($code);
        $record = DB::table('phone_email_verifications')->where('user_id', $user->id)->first();
        $this->assertNotNull($record);
        $this->assertSame('whatsapp', $record->channel);
        $this->assertTrue(Hash::check($code, $record->code_hash));
        $this->assertNotNull($user->fresh()->whatsapp_opted_in_at);
        $this->assertSame('+971501234567', $user->fresh()->whatsapp_opt_in_phone);

        $this->post(route('phone.check'), ['code' => $code])
            ->assertRedirect(route('profile.show'));

        $this->assertNotNull($user->fresh()->phone_verified_at);
        $this->assertSame('whatsapp', $user->fresh()->phone_confirmation_method);
        $this->assertDatabaseMissing('phone_email_verifications', ['user_id' => $user->id]);
    }

    public function test_whatsapp_api_failure_falls_back_to_verified_email_and_records_email_channel(): void
    {
        $this->enableWhatsApp();
        Http::fake([
            'graph.facebook.com/*' => Http::response(['error' => ['message' => 'provider unavailable']], 503),
        ]);
        Mail::fake();

        $user = User::factory()->create();
        $this->actingAs($user)
            ->post(route('phone.send'), [
                'phone' => '+971501234568',
                'whatsapp_consent' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('codeSent', true)
            ->assertSessionHas('codeChannel', 'email');

        $code = null;
        Mail::assertSent(PhoneEmailVerificationCodeMail::class, function (PhoneEmailVerificationCodeMail $mail) use ($user, &$code): bool {
            $code = $mail->code;

            return $mail->hasTo($user->email) && $mail->phone === '+971501234568';
        });

        $record = DB::table('phone_email_verifications')->where('user_id', $user->id)->first();
        $this->assertNotNull($record);
        $this->assertSame('email', $record->channel);
        $this->assertIsString($code);
        $this->assertTrue(Hash::check($code, $record->code_hash));
        $this->assertNotNull($user->fresh()->whatsapp_opted_in_at);

        $this->post(route('phone.check'), ['code' => $code])
            ->assertRedirect(route('profile.show'));

        $this->assertSame('email', $user->fresh()->phone_confirmation_method);
    }

    public function test_without_explicit_whatsapp_consent_code_is_sent_only_by_email(): void
    {
        $this->enableWhatsApp();
        Http::fake();
        Mail::fake();

        $user = User::factory()->create();
        $this->actingAs($user)
            ->post(route('phone.send'), ['phone' => '+971501234569'])
            ->assertRedirect()
            ->assertSessionHas('codeChannel', 'email');

        Http::assertNothingSent();
        Mail::assertSent(PhoneEmailVerificationCodeMail::class);
        $record = DB::table('phone_email_verifications')->where('user_id', $user->id)->first();
        $this->assertSame('email', $record->channel);
        $this->assertNull($user->fresh()->whatsapp_opted_in_at);
        $this->assertNull($user->fresh()->whatsapp_opt_in_phone);
    }
}
