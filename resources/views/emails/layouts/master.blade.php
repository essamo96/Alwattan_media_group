@php
    $logoSrc = \App\Support\MailLayoutData::logoSrc(isset($message) ? $message : null);
    $logoWidth = (int) config('alwattan_mail.logo_width', 72);
    $logoHeight = (int) config('alwattan_mail.logo_height', 58);
    $socialLinks = \App\Support\MailLayoutData::socialLinks();
    $contactEmail = \App\Support\MailLayoutData::contactEmail();
    $homeUrl = route('homepage.view');
    $digitalUrl = route('digital_media.public');
    $contactUrl = $homeUrl . '#section-contact';
    $privacyUrl = \App\Support\MailLayoutData::privacyUrl();
    $year = date('Y');
@endphp
<!DOCTYPE html>
<html lang="en" dir="ltr" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>@yield('title', 'Alwattan Media Group')</title>
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
    <style>
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }
        body { margin: 0 !important; padding: 0 !important; width: 100% !important; }
        a[x-apple-data-detectors] { color: inherit !important; text-decoration: none !important; }
        @media only screen and (max-width: 620px) {
            .email-container { width: 100% !important; max-width: 100% !important; }
            .email-px { padding-left: 22px !important; padding-right: 22px !important; }
            .stack { display: block !important; width: 100% !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f9;width:100%;">
    <div style="display:none;font-size:1px;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all;">
        @yield('preheader', 'A message from Alwattan Media Group.')
        &nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f4f6f9" style="background-color:#f4f6f9;margin:0;padding:0;width:100%;">
        <tr>
            <td align="center" style="padding:32px 12px;">
                <table role="presentation" class="email-container" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;margin:0 auto;">
                    <tr>
                        <td bgcolor="#213478" style="background-color:#213478;border-radius:12px 12px 0 0;padding:0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td class="email-px" style="padding:22px 32px 18px 32px;">
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td valign="middle" style="padding:0 14px 0 0;">
                                                    <img src="{{ $logoSrc }}" width="{{ $logoWidth }}" height="{{ $logoHeight }}" alt="Alwattan Media Group" style="display:block;width:{{ $logoWidth }}px;height:{{ $logoHeight }}px;border:0;outline:none;text-decoration:none;font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:700;color:#ffffff;">
                                                </td>
                                                <td valign="middle" style="font-family:Arial,Helvetica,sans-serif;">
                                                    <div style="font-size:16px;line-height:20px;font-weight:700;letter-spacing:0.4px;color:#ffffff;">Alwattan Media Group</div>
                                                    <div style="font-size:12px;line-height:16px;color:#c5d0e6;padding-top:3px;">Member correspondence</div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td height="4" bgcolor="#0077ff" style="background-color:#0077ff;font-size:0;line-height:0;">&nbsp;</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td bgcolor="#ffffff" class="email-px" style="background-color:#ffffff;padding:36px 40px 32px 40px;font-family:Arial,Helvetica,sans-serif;color:#1c2434;">
                            @hasSection('eyebrow')
                                <p style="margin:0 0 10px 0;font-size:12px;line-height:16px;font-weight:700;letter-spacing:1.4px;text-transform:uppercase;color:#0077ff;">@yield('eyebrow')</p>
                            @endif
                            @hasSection('heading')
                                <h1 style="margin:0 0 18px 0;font-size:26px;line-height:34px;font-weight:700;color:#213478;">@yield('heading')</h1>
                            @endif
                            @yield('content')
                        </td>
                    </tr>

                    <tr>
                        <td bgcolor="#152448" class="email-px" style="background-color:#152448;border-radius:0 0 12px 12px;padding:28px 32px 24px 32px;font-family:Arial,Helvetica,sans-serif;">
                            @if(count($socialLinks))
                                <p style="margin:0 0 12px 0;font-size:11px;line-height:16px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:#8ea0c2;">Follow</p>
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 8px 0;">
                                    @foreach(array_chunk($socialLinks, 3) as $row)
                                        <tr>
                                            @foreach($row as $social)
                                                <td width="33%" align="center" valign="top" style="padding:0 6px 14px 6px;">
                                                    <a href="{{ $social['url'] }}" target="_blank" title="{{ $social['label'] }}" style="text-decoration:none;">
                                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center">
                                                            <tr>
                                                                <td width="36" height="36" align="center" valign="middle" bgcolor="#0077ff" style="width:36px;height:36px;background-color:#0077ff;border-radius:18px;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:36px;font-weight:700;color:#ffffff;text-align:center;">
                                                                    {{ $social['mark'] }}
                                                                </td>
                                                            </tr>
                                                        </table>
                                                        <div style="padding-top:6px;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:16px;color:#e6edf8;">{{ $social['label'] }}</div>
                                                    </a>
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </table>
                            @endif

                            <p style="margin:0 0 16px 0;font-size:13px;line-height:22px;">
                                <a href="{{ $homeUrl }}" style="color:#d5e4ff;text-decoration:none;">Official Website</a>
                                <span style="color:#5d7096;">&nbsp;&middot;&nbsp;</span>
                                <a href="{{ $digitalUrl }}" style="color:#d5e4ff;text-decoration:none;">Digital Media</a>
                                <span style="color:#5d7096;">&nbsp;&middot;&nbsp;</span>
                                <a href="{{ $contactUrl }}" style="color:#d5e4ff;text-decoration:none;">Contact Us</a>
                                <span style="color:#5d7096;">&nbsp;&middot;&nbsp;</span>
                                <a href="{{ $privacyUrl }}" style="color:#d5e4ff;text-decoration:none;">Privacy Policy</a>
                            </p>

                            <p style="margin:0 0 8px 0;font-size:12px;line-height:18px;color:#9aabc8;">
                                &copy; {{ $year }} Alwattan Media Group. All rights reserved.
                            </p>
                            <p style="margin:0;font-size:12px;line-height:18px;color:#7f91b0;">
                                This message was sent automatically by the Alwattan Media Group member portal. Please do not reply directly to this email.
                                @if($contactEmail)
                                    For assistance, write to <a href="mailto:{{ $contactEmail }}" style="color:#d5e4ff;text-decoration:none;">{{ $contactEmail }}</a>.
                                @endif
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
