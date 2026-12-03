<?php

namespace App\Http\Controllers;

use App\Services\PhoneVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class PhoneVerificationController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $email = (string) $user->email;
        [$localPart, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $maskedEmail = mb_substr($localPart, 0, 1)
            .str_repeat('•', max(2, mb_strlen($localPart) - 1))
            .'@'.$domain;

        $whatsappOptedIn = $user->whatsapp_opted_in_at !== null
            && $user->whatsapp_opt_in_phone === $user->phone;

        return view('auth.verify-phone', compact('maskedEmail', 'whatsappOptedIn'));
    }

    public function send(Request $request, PhoneVerification $verification)
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')->with(
                'error',
                app()->getLocale() === 'ar'
                    ? 'يرجى تأكيد بريدك الإلكتروني أولاً قبل تأكيد بيانات رقم الهاتف.'
                    : 'Please verify your email address before confirming your phone contact details.'
            );
        }

        // Normalize spaces before validating strict international E.164 format.
        $submittedPhone = $request->input('phone');
        if (is_string($submittedPhone)) {
            $request->merge([
                'phone' => preg_replace('/\s+/', '', $submittedPhone),
            ]);
        }

        $validated = $request->validate([
            'phone' => [
                'required',
                'string',
                'regex:/^\+[1-9]\d{7,14}$/',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],
        ]);

        $phone = $validated['phone'];
        $isArabic = app()->getLocale() === 'ar';
        $useWhatsapp = $request->boolean('whatsapp_consent');

        if ($user->phone_verified_at && $user->phone === $phone) {
            // A checkbox can revoke or record consent even when no new OTP is needed.
            $user->forceFill([
                'whatsapp_opted_in_at' => $useWhatsapp
                    ? ($user->whatsapp_opted_in_at ?: now())
                    : null,
                'whatsapp_opt_in_phone' => $useWhatsapp ? $phone : null,
            ])->save();

            $message = $isArabic
                ? 'سبق تأكيد بيانات رقم الهاتف. تم تحديث تفضيل استقبال رموز واتساب.'
                : 'These phone contact details are already confirmed. Your WhatsApp code preference has been updated.';

            return redirect()->route('profile.show')->with('success', $message);
        }

        try {
            $channel = $verification->send($phone, $useWhatsapp);

            // Change the active phone only after at least one provider accepted the code.
            $user->forceFill([
                'phone' => $phone,
                'phone_verified_at' => null,
                'phone_confirmation_method' => null,
                'whatsapp_opted_in_at' => $useWhatsapp ? now() : null,
                'whatsapp_opt_in_phone' => $useWhatsapp ? $phone : null,
            ])->save();

            $message = $channel === 'whatsapp'
                ? ($isArabic
                    ? 'أرسلنا رمز التأكيد عبر واتساب إلى الرقم المدخل.'
                    : 'A confirmation code has been sent to the WhatsApp account for this number.')
                : ($isArabic
                    ? 'أرسلنا رمز التأكيد إلى بريدك الإلكتروني الموثّق.'
                    : 'A confirmation code has been sent to your verified email address.');

            return back()
                ->with('codeSent', true)
                ->with('codeChannel', $channel)
                ->with('success', $message);
        } catch (Throwable $exception) {
            Log::error('Phone verification send failed.', [
                'exception_type' => get_class($exception),
            ]);

            return back()
                ->withErrors([
                    'phone' => $isArabic
                        ? 'تعذر إرسال رمز التأكيد عبر واتساب أو البريد الإلكتروني. حاول مرة أخرى لاحقاً.'
                        : 'Unable to send the confirmation code by WhatsApp or email. Please try again later.',
                ])
                ->with('codeSent', false);
        }
    }

    public function check(Request $request, PhoneVerification $verification)
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $user = $request->user();
        $isArabic = app()->getLocale() === 'ar';

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        if (! $user->phone) {
            return back()->withErrors([
                'code' => $isArabic ? 'رقم الهاتف غير موجود.' : 'Phone number not found.',
            ]);
        }

        try {
            if ($verification->approved($user->phone, $validated['code'])) {
                $channel = $user->fresh()->phone_confirmation_method;
                $message = $channel === 'whatsapp'
                    ? ($isArabic
                        ? 'تم تأكيد الوصول إلى حساب واتساب المرتبط بالرقم. هذا لا يثبت ملكية شريحة الهاتف.'
                        : 'Access to the WhatsApp account associated with this number was confirmed. This does not prove SIM ownership.')
                    : ($isArabic
                        ? 'تم تأكيد بيانات رقم الهاتف عبر بريدك الإلكتروني. هذا لا يثبت ملكية الرقم.'
                        : 'Phone contact details confirmed using email. This does not prove ownership of the phone number.');

                return redirect()->route('profile.show')->with('success', $message);
            }

            $pendingChannel = DB::table('phone_email_verifications')
                ->where('user_id', $user->id)
                ->value('channel') ?? 'email';

            return back()
                ->withErrors([
                    'code' => $isArabic
                        ? 'الرمز غير صحيح أو انتهت صلاحيته. اطلب رمزاً جديداً وحاول مرة أخرى.'
                        : 'The code is invalid or has expired. Request a new code and try again.',
                ])
                ->with('codeSent', true)
                ->with('codeChannel', $pendingChannel);
        } catch (Throwable $exception) {
            Log::error('Phone verification check failed.', [
                'exception_type' => get_class($exception),
            ]);

            return back()
                ->withErrors([
                    'code' => $isArabic
                        ? 'تعذر إكمال التأكيد. حاول مرة أخرى.'
                        : 'Confirmation failed. Please try again.',
                ])
                ->with('codeSent', true);
        }
    }
}
