<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Murwaj confirmation code</title>
</head>
<body style="margin:0;padding:32px 12px;background:#f4f5f7;font-family:Arial,Helvetica,sans-serif;color:#252525;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:18px;overflow:hidden;">
        <tr>
            <td style="padding:30px 24px;text-align:center;background:#f97316;color:#ffffff;">
                <div style="font-size:26px;font-weight:800;letter-spacing:.4px;">{{ config('app.name', 'Murwaj') }}</div>
                <p style="margin:8px 0 0;font-size:14px;color:#fff7ed;">تأكيد بيانات الهاتف | Phone contact confirmation</p>
            </td>
        </tr>
        <tr>
            <td style="padding:32px 28px;">
                <p style="margin:0 0 14px;font-size:16px;line-height:1.7;">مرحباً {{ $userName }}،</p>
                <p style="margin:0 0 8px;font-size:15px;line-height:1.8;">استخدم الرمز التالي لتأكيد بيانات رقم الهاتف المرتبط بحسابك في مُروَّج عبر بريدك الإلكتروني الموثّق:</p>
                <p style="margin:0 0 18px;font-size:14px;line-height:1.7;color:#555;">Hello {{ $userName }}, use the code below to confirm the phone contact details on your Murwaj account through your verified email address.</p>
                <div dir="ltr" style="margin:24px 0;padding:20px 12px;border:1px solid #fed7aa;border-radius:14px;background:#fff7ed;text-align:center;">
                    <div style="font-size:34px;font-weight:800;letter-spacing:9px;color:#c2410c;">{{ $code }}</div>
                    <div style="margin-top:8px;font-size:12px;color:#7c2d12;">{{ $phone }}</div>
                </div>
                <p style="margin:0 0 8px;font-size:13px;line-height:1.7;color:#555;">صلاحية الرمز {{ $expiresInMinutes }} دقائق، ويُستخدم مرة واحدة فقط.</p>
                <p style="margin:0 0 18px;font-size:13px;line-height:1.7;color:#555;">This code expires in {{ $expiresInMinutes }} minutes and can only be used once.</p>
                <div style="padding:16px;border-radius:12px;background:#f3f4f6;font-size:12px;line-height:1.8;color:#4b5563;">
                    <strong>تنبيه أمني | Security notice</strong><br>
                    هذا الإجراء يؤكد إمكانية الوصول إلى بريدك الإلكتروني فقط، ولا يثبت ملكيتك لرقم الهاتف أو إمكانية استقبال المكالمات والرسائل عليه.<br>
                    This confirms access to your email address only. It does not prove ownership of the phone number or the ability to receive calls or SMS on it.
                </div>
                <p style="margin:20px 0 0;font-size:12px;line-height:1.7;color:#888;">إذا لم تطلب هذا الرمز، يمكنك تجاهل هذه الرسالة. لا تشارك الرمز مع أي شخص.<br>If you did not request this code, you can ignore this email. Never share the code with anyone.</p>
            </td>
        </tr>
        <tr>
            <td style="padding:18px;text-align:center;background:#252525;color:#d1d5db;font-size:12px;">© {{ date('Y') }} {{ config('app.name', 'Murwaj') }}</td>
        </tr>
    </table>
</body>
</html>
