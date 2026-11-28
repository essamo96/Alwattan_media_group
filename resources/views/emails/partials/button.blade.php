@php
    $href = $href ?? '#';
    $label = $label ?? 'Continue';
@endphp
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:28px 0 8px 0;">
    <tr>
        <td align="center" bgcolor="#0077ff" style="border-radius:6px;background-color:#0077ff;">
            <!--[if mso]>
            <v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{{ $href }}" style="height:48px;v-text-anchor:middle;width:248px;" arcsize="12%" strokecolor="#0077ff" fillcolor="#0077ff">
                <w:anchorlock/>
                <center style="color:#ffffff;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;">{{ $label }}</center>
            </v:roundrect>
            <![endif]-->
            <!--[if !mso]><!-->
            <a href="{{ $href }}" target="_blank" style="display:inline-block;padding:14px 28px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:20px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:6px;background-color:#0077ff;">{{ $label }}</a>
            <!--<![endif]-->
        </td>
    </tr>
</table>
