<!doctype html>
<html lang="ar" dir="rtl">
<body style="margin:0;background:#f8f3ed;color:#2c1a12;font-family:Tahoma,Arial,sans-serif;line-height:1.8">
    <main style="max-width:620px;margin:32px auto;background:#fff;border:1px solid #ead6c4;border-radius:12px;padding:32px">
        <h1 style="margin-top:0;color:#6b351d;font-size:23px">منصة اليمن للجودة والاعتماد</h1>
        <p>مرحباً {{ $user->name }}،</p>
        <p>{{ $purpose }}</p>
        <p>استخدم البيانات التالية لتسجيل الدخول:</p>
        <table style="width:100%;border-collapse:collapse;background:#fff8f1">
            <tr><td style="padding:10px;border:1px solid #ead6c4"><strong>اسم المستخدم</strong></td><td style="padding:10px;border:1px solid #ead6c4;direction:ltr;text-align:right">{{ $user->username }}</td></tr>
            <tr><td style="padding:10px;border:1px solid #ead6c4"><strong>كلمة المرور المؤقتة</strong></td><td style="padding:10px;border:1px solid #ead6c4;direction:ltr;text-align:right">{{ $temporaryPassword }}</td></tr>
        </table>
        <p style="color:#8b3b21"><strong>تنبيه:</strong> سيطلب منك النظام تغيير كلمة المرور فور تسجيل الدخول. لا تشارك هذه الرسالة مع أي شخص.</p>
        <p>رابط المنصة: <a href="{{ config('app.url') }}">{{ config('app.url') }}</a></p>
    </main>
</body>
</html>
