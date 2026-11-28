<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>طلب عضوية جديد</title></head>
<body style="font-family:Arial,sans-serif;line-height:1.7;color:#222;background:#f5f8fa;padding:24px;">
    <div style="max-width:560px;margin:0 auto;background:#fff;border-radius:12px;padding:28px;border:1px solid #eef2f6;">
        <div dir="rtl">
            <h2 style="margin:0 0 12px;color:#0f1b3d;">طلب عضوية جديد</h2>
            <p style="margin:0 0 16px;color:#4b5675;">وصل طلب عضوية جديد ويحتاج مراجعة من لوحة التحكم.</p>
            <table style="width:100%;border-collapse:collapse;margin-bottom:20px;">
                <tr>
                    <td style="padding:8px 0;color:#8792ad;width:120px;">الاسم</td>
                    <td style="padding:8px 0;font-weight:700;">{{ $member->name }}</td>
                </tr>
                <tr>
                    <td style="padding:8px 0;color:#8792ad;">البريد</td>
                    <td style="padding:8px 0;">{{ $member->email }}</td>
                </tr>
                <tr>
                    <td style="padding:8px 0;color:#8792ad;">الهاتف</td>
                    <td style="padding:8px 0;">{{ $member->phone ?: '—' }}</td>
                </tr>
                @if($member->notes)
                <tr>
                    <td style="padding:8px 0;color:#8792ad;vertical-align:top;">ملاحظات</td>
                    <td style="padding:8px 0;">{{ $member->notes }}</td>
                </tr>
                @endif
            </table>
            <a href="{{ route('membership_requests.view') }}"
               style="display:inline-block;background:#0077ff;color:#fff;text-decoration:none;padding:12px 20px;border-radius:8px;font-weight:700;">
                مراجعة الطلبات
            </a>
        </div>
    </div>
</body>
</html>
