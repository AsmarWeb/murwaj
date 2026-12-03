<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePhoneIsVerified
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->phone_verified_at) {
            $message = app()->getLocale() === 'ar'
                ? 'يرجى تأكيد بيانات رقم الهاتف عبر بريدك الإلكتروني الموثّق قبل المتابعة.'
                : 'Please confirm your phone contact details using your verified email address before continuing.';

            return redirect()
                ->route('profile.show')
                ->with('error', $message);
        }

        return $next($request);
    }
}
