@extends('emails.layouts.master')

@section('title', 'Membership request update')
@section('preheader', 'An update on your membership request to Alwattan Media Group.')
@section('eyebrow', 'Membership')
@section('heading', 'An update on your request')

@section('content')
    <p style="margin:0 0 16px 0;font-size:16px;line-height:26px;color:#1c2434;">Dear {{ $member->name }},</p>
    <p style="margin:0 0 16px 0;font-size:16px;line-height:26px;color:#1c2434;">Thank you for applying for membership of Alwattan Media Group. After careful review, we are unable to approve your request at this time.</p>
    @if($member->rejection_reason)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 16px 0;border:1px solid #d5deec;border-radius:8px;background-color:#f7f9fc;">
            <tr>
                <td style="padding:16px 18px;font-family:Arial,Helvetica,sans-serif;">
                    <div style="font-size:12px;line-height:16px;font-weight:700;letter-spacing:1.1px;text-transform:uppercase;color:#0077ff;margin:0 0 8px 0;">Reason</div>
                    <div style="font-size:15px;line-height:24px;color:#1c2434;">{{ $member->rejection_reason }}</div>
                </td>
            </tr>
        </table>
    @endif
    <p style="margin:0 0 16px 0;font-size:16px;line-height:26px;color:#1c2434;">Should your circumstances change, you are welcome to submit a new application. We appreciate the time you gave to this request.</p>
    <p style="margin:24px 0 0 0;font-size:16px;line-height:26px;color:#1c2434;">With regards,<br><strong style="color:#213478;">Alwattan Media Group</strong></p>
@endsection
