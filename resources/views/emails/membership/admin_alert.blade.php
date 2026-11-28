@extends('emails.layouts.master')

@section('title', 'New membership request')
@section('preheader', 'A new membership request requires review.')
@section('eyebrow', 'Editorial desk')
@section('heading', 'A new membership request')

@section('content')
    <p style="margin:0 0 16px 0;font-size:16px;line-height:26px;color:#1c2434;">A new application has been submitted and is awaiting review in the administration desk.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 8px 0;border:1px solid #d5deec;border-radius:8px;background-color:#f7f9fc;">
        <tr>
            <td width="140" style="padding:12px 18px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:22px;color:#5c6b82;">Name</td>
            <td style="padding:12px 18px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:22px;font-weight:700;color:#213478;">{{ $member->name }}</td>
        </tr>
        <tr>
            <td width="140" style="padding:12px 18px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:22px;color:#5c6b82;border-top:1px solid #e4ebf5;">Email</td>
            <td style="padding:12px 18px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:22px;color:#1c2434;border-top:1px solid #e4ebf5;">{{ $member->email }}</td>
        </tr>
        <tr>
            <td width="140" style="padding:12px 18px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:22px;color:#5c6b82;border-top:1px solid #e4ebf5;">Telephone</td>
            <td style="padding:12px 18px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:22px;color:#1c2434;border-top:1px solid #e4ebf5;">{{ $member->phone ?: '—' }}</td>
        </tr>
        @if($member->notes)
            <tr>
                <td width="140" valign="top" style="padding:12px 18px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:22px;color:#5c6b82;border-top:1px solid #e4ebf5;">Notes</td>
                <td valign="top" style="padding:12px 18px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:22px;color:#1c2434;border-top:1px solid #e4ebf5;">{{ $member->notes }}</td>
            </tr>
        @endif
    </table>

    @include('emails.partials.button', ['href' => route('membership_requests.view'), 'label' => 'Review applications'])
@endsection
