<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>New WhatsApp Message — {{ $store }}</title>
    <style>
        table, td { border-collapse: collapse !important; mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        body { margin: 0; padding: 0; width: 100%; background-color: #F7F4EA; font-family: Inter, 'Segoe UI', Arial, Helvetica, sans-serif; }
        img { border: 0; line-height: 100%; outline: none; text-decoration: none; }
        a { color: #6F8736; }
    </style>
</head>
<body style="margin:0; padding:0; width:100%; background-color:#F7F4EA; font-family: Inter, 'Segoe UI', Arial, Helvetica, sans-serif;">
    <span style="display:none !important; visibility:hidden; mso-hide:all; font-size:1px; color:#F7F4EA; line-height:1px; max-height:0; max-width:0; opacity:0; overflow:hidden;">
        New WhatsApp message from {{ $senderName }} ({{ $phone }}): {{ $messageBody }}
    </span>

    <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#F7F4EA;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="max-width:600px; margin:0 auto;">
                    <tr>
                        <td align="center" style="padding-bottom:20px;">
                            <img src="{{ $logo }}" alt="{{ $store }}" width="150" height="auto" style="display:inline-block; width:150px; max-width:150px; height:auto;">
                        </td>
                    </tr>
                </table>

                <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="max-width:600px; margin:0 auto; background-color:#FFFFFF; border-radius:18px; overflow:hidden; box-shadow:0 12px 40px rgba(38,61,37,0.08);">
                    <tr>
                        <td align="center" style="background-color:#263D25; padding:30px 36px 26px 36px;">
                            <div style="font-size:11px; letter-spacing:2.5px; color:#7BE0A0; font-weight:700; text-transform:uppercase;">WhatsApp Live Chat Alert</div>
                            <h1 style="margin:8px 0 0 0; font-size:22px; line-height:1.3; color:#F7F4EA; font-weight:700;">
                                New Customer Message
                            </h1>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:30px 36px 26px 36px;">
                            <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#F7F4EA; border-radius:12px; margin-bottom:20px;">
                                <tr>
                                    <td style="padding:16px 20px;">
                                        <div style="font-size:16px; font-weight:700; color:#263D25;">{{ $senderName }}</div>
                                        <div style="font-size:13px; color:#5A665B; margin-top:4px;">
                                            <strong>Phone:</strong> {{ $phone }} &nbsp;&middot;&nbsp;
                                            <strong>Type:</strong> {{ $typeLabel }} &nbsp;&middot;&nbsp;
                                            <strong>Unread:</strong> {{ $unreadCount }}
                                        </div>
                                        <div style="font-size:12px; color:#788378; margin-top:4px;">
                                            Received at {{ $receivedAt }}
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#E7F8EE; border-left:4px solid #25D366; border-radius:8px; margin-bottom:24px;">
                                <tr>
                                    <td style="padding:18px 20px; font-size:15px; line-height:1.65; color:#1B2B1E; white-space:pre-wrap;">{{ $messageBody }}</td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" style="padding:4px 0 10px 0;">
                                        <a href="{{ $inboxUrl }}" style="display:inline-block; background-color:#1E7E43; color:#FFFFFF; font-size:14px; font-weight:700; text-decoration:none; padding:13px 30px; border-radius:999px;">
                                            Reply in WhatsApp Inbox &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:14px 0 0 0; font-size:12px; line-height:1.6; color:#788378; text-align:center;">
                                You have a 24-hour free reply window from this customer's message.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td height="1" style="background-color:#E6E2D6;"><div style="height:1px; line-height:1px; font-size:1px;">&nbsp;</div></td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:20px 32px; font-size:12px; line-height:1.6; color:#6B736B;">
                            {{ strtoupper($store) }} Admin Notification &middot; Manage this alert under <strong>Admin &rarr; Settings &rarr; WhatsApp</strong>.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
