@extends('emails.layouts.master')

@section('title', 'Purchase request update')
@section('preheader')
{{ $statusCopy['preheader'] }}
@endsection
@section('eyebrow', 'Digital Media')
@section('heading')
{{ $statusCopy['heading'] }}
@endsection

@section('content')
    <p style="margin:0 0 16px 0;font-size:16px;line-height:26px;color:#1c2434;">Dear {{ $purchase->member->name }},</p>
    <p style="margin:0 0 16px 0;font-size:16px;line-height:26px;color:#1c2434;">{{ $statusCopy['lead'] }}</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 8px 0;border:1px solid #d5deec;border-radius:8px;background-color:#f7f9fc;">
        <tr>
            <td width="140" style="padding:12px 18px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:22px;color:#5c6b82;">Title</td>
            <td style="padding:12px 18px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:22px;font-weight:700;color:#213478;">{{ $title }}</td>
        </tr>
        <tr>
            <td width="140" style="padding:12px 18px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:22px;color:#5c6b82;border-top:1px solid #e4ebf5;">Status</td>
            <td style="padding:12px 18px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:22px;color:#1c2434;border-top:1px solid #e4ebf5;">{{ $statusCopy['label'] }}</td>
        </tr>
        @if($purchase->admin_note)
            <tr>
                <td width="140" valign="top" style="padding:12px 18px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:22px;color:#5c6b82;border-top:1px solid #e4ebf5;">Note</td>
                <td valign="top" style="padding:12px 18px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:22px;color:#1c2434;border-top:1px solid #e4ebf5;">{{ $purchase->admin_note }}</td>
            </tr>
        @endif
    </table>

    @include('emails.partials.button', ['href' => $portalUrl, 'label' => 'View purchase requests'])

    <p style="margin:24px 0 0 0;font-size:16px;line-height:26px;color:#1c2434;">With regards,<br><strong style="color:#213478;">Alwattan Media Group</strong></p>
@endsection
