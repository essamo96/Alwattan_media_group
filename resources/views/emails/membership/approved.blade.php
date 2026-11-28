@extends('emails.layouts.master')

@section('title', 'Membership approved')
@section('preheader', 'Your membership has been approved. Your sign-in credentials are inside.')
@section('eyebrow', 'Membership')
@section('heading', 'Welcome to the member portal')

@section('content')
    <p style="margin:0 0 16px 0;font-size:16px;line-height:26px;color:#1c2434;">Dear {{ $member->name }},</p>
    <p style="margin:0 0 16px 0;font-size:16px;line-height:26px;color:#1c2434;">We are pleased to confirm that your membership of Alwattan Media Group has been approved. You may now sign in to the member portal with the credentials below.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:22px 0 8px 0;border:1px solid #d5deec;border-radius:8px;background-color:#f7f9fc;">
        <tr>
            <td colspan="2" style="padding:14px 18px 6px 18px;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:16px;font-weight:700;letter-spacing:1.1px;text-transform:uppercase;color:#0077ff;">Your credentials</td>
        </tr>
        <tr>
            <td width="168" valign="top" style="padding:10px 18px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:22px;color:#5c6b82;">Username</td>
            <td valign="top" style="padding:10px 18px;font-family:Consolas,Courier New,monospace;font-size:15px;line-height:22px;font-weight:700;color:#213478;">{{ $member->username }}</td>
        </tr>
        <tr>
            <td width="168" valign="top" style="padding:10px 18px 16px 18px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:22px;color:#5c6b82;border-top:1px solid #e4ebf5;">Temporary password</td>
            <td valign="top" style="padding:10px 18px 16px 18px;font-family:Consolas,Courier New,monospace;font-size:15px;line-height:22px;font-weight:700;color:#213478;border-top:1px solid #e4ebf5;">{{ $plainPassword }}</td>
        </tr>
    </table>

    @include('emails.partials.button', ['href' => $loginUrl, 'label' => 'Access Member Portal'])

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:18px 0 0 0;">
        <tr>
            <td style="border-left:3px solid #0077ff;padding:4px 0 4px 14px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:22px;color:#3d4b63;">
                For the security of your account, please replace this temporary password immediately after your first sign-in. Do not forward this message.
            </td>
        </tr>
    </table>

    <p style="margin:24px 0 0 0;font-size:16px;line-height:26px;color:#1c2434;">With regards,<br><strong style="color:#213478;">Alwattan Media Group</strong></p>
@endsection
