<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Membership Rejected</title></head>
<body style="font-family:Arial,sans-serif;line-height:1.6;color:#222;">
    <div dir="rtl" style="margin-bottom:24px;">
        <h2>مرحباً {{ $member->name }}</h2>
        <p>نأسف لإبلاغك بأن طلب العضوية قد تم <strong>رفضه</strong>.</p>
        @if($member->rejection_reason)
            <p><strong>السبب:</strong> {{ $member->rejection_reason }}</p>
        @endif
    </div>
    <hr>
    <div dir="ltr">
        <h2>Hello {{ $member->name }}</h2>
        <p>We regret to inform you that your membership request has been <strong>rejected</strong>.</p>
        @if($member->rejection_reason)
            <p><strong>Reason:</strong> {{ $member->rejection_reason }}</p>
        @endif
    </div>
</body>
</html>
