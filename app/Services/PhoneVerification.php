<?php

namespace App\Services;

use App\Mail\PhoneEmailVerificationCodeMail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

/**
 * Issues a one-time phone-contact confirmation challenge.
 * WhatsApp is attempted only after explicit opt-in; verified email is the fallback.
 */
class PhoneVerification
{
    public const CODE_TTL_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public function __construct(private readonly WhatsAppCloudApi $whatsapp)
    {
    }

    /**
     * Send a six-digit code and return the channel that accepted the message.
     *
     * @return 'whatsapp'|'email'
     */
    public function send(string $phone, bool $useWhatsapp = false): string
    {
        $user = Auth::user();

        if (! $user || ! $user->hasVerifiedEmail()) {
            throw new RuntimeException('A verified account email is required.');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // One active code per account. Only the hash is persisted.
        DB::table('phone_email_verifications')->where('user_id', $user->id)->delete();

        $verificationId = DB::table('phone_email_verifications')->insertGetId([
            'user_id' => $user->id,
            'phone' => $phone,
            'email' => $user->email,
            'channel' => $useWhatsapp ? 'whatsapp' : 'email',
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($useWhatsapp) {
            try {
                $this->whatsapp->sendAuthenticationCode($phone, $code);

                return 'whatsapp';
            } catch (Throwable $exception) {
                // Provider rejection/timeouts fall back to verified email.
                // Never log the access token, recipient, or OTP.
                Log::warning('WhatsApp verification send failed; using email fallback.', [
                    'exception_type' => get_class($exception),
                ]);

                DB::table('phone_email_verifications')
                    ->where('id', $verificationId)
                    ->update([
                        'channel' => 'email',
                        'updated_at' => now(),
                    ]);
            }
        }

        try {
            Mail::to($user->email)->send(
                new PhoneEmailVerificationCodeMail(
                    code: $code,
                    phone: $phone,
                    userName: $user->name,
                )
            );
        } catch (Throwable $exception) {
            DB::table('phone_email_verifications')->where('id', $verificationId)->delete();

            throw $exception;
        }

        return 'email';
    }

    public function approved(string $phone, string $code): bool
    {
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        return DB::transaction(function () use ($user, $phone, $code): bool {
            // Lock the account first to serialize confirmation against profile changes.
            $lockedUser = DB::table('users')
                ->where('id', $user->id)
                ->lockForUpdate()
                ->first();

            if (
                ! $lockedUser ||
                ! $lockedUser->email_verified_at ||
                $lockedUser->phone !== $phone
            ) {
                DB::table('phone_email_verifications')
                    ->where('user_id', $user->id)
                    ->delete();

                return false;
            }

            $verification = DB::table('phone_email_verifications')
                ->where('user_id', $user->id)
                ->where('phone', $phone)
                ->lockForUpdate()
                ->first();

            if (! $verification) {
                return false;
            }

            // A challenge is valid only for the verified email used at send time.
            if ($verification->email !== $lockedUser->email) {
                DB::table('phone_email_verifications')
                    ->where('id', $verification->id)
                    ->delete();

                return false;
            }

            if (Carbon::parse($verification->expires_at)->isPast()) {
                DB::table('phone_email_verifications')
                    ->where('id', $verification->id)
                    ->delete();

                return false;
            }

            if ((int) $verification->attempts >= self::MAX_ATTEMPTS) {
                DB::table('phone_email_verifications')
                    ->where('id', $verification->id)
                    ->delete();

                return false;
            }

            if (! Hash::check($code, $verification->code_hash)) {
                $attempts = (int) $verification->attempts + 1;

                if ($attempts >= self::MAX_ATTEMPTS) {
                    DB::table('phone_email_verifications')
                        ->where('id', $verification->id)
                        ->delete();
                } else {
                    DB::table('phone_email_verifications')
                        ->where('id', $verification->id)
                        ->update([
                            'attempts' => $attempts,
                            'updated_at' => now(),
                        ]);
                }

                return false;
            }

            $channel = in_array($verification->channel, ['whatsapp', 'email'], true)
                ? $verification->channel
                : 'email';

            // Persist confirmation and consume the code in the same transaction.
            DB::table('users')
                ->where('id', $lockedUser->id)
                ->update([
                    'phone_verified_at' => now(),
                    'phone_confirmation_method' => $channel,
                    'updated_at' => now(),
                ]);

            DB::table('phone_email_verifications')
                ->where('id', $verification->id)
                ->delete();

            return true;
        });
    }
}
