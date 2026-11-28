<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Membership Pending</title></head>
<body style="font-family:Arial,sans-serif;line-height:1.6;color:#222;">
    <div dir="rtl" style="margin-bottom:24px;">
        <h2>مرحباً {{ $member->name }}</h2>
        <p>تم استلام طلب عضويتك في مجموعة الوطن الإعلامية وهو الآن <strong>قيد المراجعة</strong>.</p>
        <p>سنُعلمك عبر البريد الإلكتروني فور اتخاذ القرار.</p>
    </div>
    <hr>
    <div dir="ltr">
        <h2>Hello {{ $member->name }}</h2>
        <p>Your membership request for Alwattan Media Group has been received and is <strong>pending review</strong>.</p>
        <p>We will email you once a decision is made.</p>
    </div>
</body>
</html>
