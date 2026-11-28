<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Membership Approved</title></head>
<body style="font-family:Arial,sans-serif;line-height:1.6;color:#222;">
    <div dir="rtl" style="margin-bottom:24px;">
        <h2>مرحباً {{ $member->name }} — تم قبول عضويتك</h2>
        <p>يمكنك الآن الدخول إلى بوابة المستخدم باستخدام البيانات التالية:</p>
        <ul>
            <li><strong>رابط الدخول:</strong> <a href="{{ $loginUrl }}">{{ $loginUrl }}</a></li>
            <li><strong>اسم المستخدم:</strong> {{ $member->username }}</li>
            <li><strong>كلمة المرور:</strong> {{ $plainPassword }}</li>
        </ul>
        <p style="color:#b45309;"><strong>مهم:</strong> يُرجى تغيير كلمة المرور مباشرة بعد أول تسجيل دخول.</p>
    </div>
    <hr>
    <div dir="ltr">
        <h2>Hello {{ $member->name }} — Membership Approved</h2>
        <p>You can now sign in to the User Portal with:</p>
        <ul>
            <li><strong>Login URL:</strong> <a href="{{ $loginUrl }}">{{ $loginUrl }}</a></li>
            <li><strong>Username:</strong> {{ $member->username }}</li>
            <li><strong>Password:</strong> {{ $plainPassword }}</li>
        </ul>
        <p style="color:#b45309;"><strong>Important:</strong> Please change your password on first login.</p>
    </div>
</body>
</html>
