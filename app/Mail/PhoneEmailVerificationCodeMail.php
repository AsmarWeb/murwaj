<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PhoneEmailVerificationCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $code,
        public string $phone,
        public string $userName,
    ) {}

    public function build(): self
    {
        $subject = app()->getLocale() === 'ar'
            ? 'رمز تأكيد بيانات رقم الهاتف - مُروَّج'
            : 'Your Murwaj phone contact confirmation code';

        return $this->subject($subject)
            ->view('emails.auth.phone-confirmation-code')
            ->with([
                'code' => $this->code,
                'phone' => $this->phone,
                'userName' => $this->userName,
                'expiresInMinutes' => 10,
            ]);
    }
}
