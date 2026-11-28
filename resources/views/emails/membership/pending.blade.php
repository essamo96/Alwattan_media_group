@extends('emails.layouts.master')

@section('title', 'Membership request received')
@section('preheader', 'Your membership request for Alwattan Media Group is under review.')
@section('eyebrow', 'Membership')
@section('heading', 'Your request has been received')

@section('content')
    <p style="margin:0 0 16px 0;font-size:16px;line-height:26px;color:#1c2434;">Dear {{ $member->name }},</p>
    <p style="margin:0 0 16px 0;font-size:16px;line-height:26px;color:#1c2434;">Thank you for your interest in Alwattan Media Group. We have received your application for membership, and it is now with our editorial team for review.</p>
    <p style="margin:0 0 16px 0;font-size:16px;line-height:26px;color:#1c2434;">You do not need to take any further action at this stage. We will write to you at this address as soon as a decision has been made.</p>
    <p style="margin:24px 0 0 0;font-size:16px;line-height:26px;color:#1c2434;">With regards,<br><strong style="color:#213478;">Alwattan Media Group</strong></p>
@endsection
