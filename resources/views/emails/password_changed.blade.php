<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Changed — CashBook One Admin</title>
</head>
<body style="margin: 0; padding: 0; background-color: #0b1329; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #f1f5f9;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #0b1329; padding: 40px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 520px; background-color: #0f172a; border-radius: 16px; border: 1px solid #1e293b; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5); overflow: hidden;">
                    <!-- Brand Header -->
                    <tr>
                        <td style="background-color: #013161; padding: 28px 32px; text-align: center; border-bottom: 2px solid #1688D4;">
                            <h1 style="margin: 0; font-size: 26px; font-weight: 800; color: #ffffff; letter-spacing: -0.5px;">
                                CashBook <span style="color: #10b981;">One</span>
                            </h1>
                            <p style="margin: 6px 0 0 0; font-size: 13px; color: #93c5fd; font-weight: 500; text-transform: uppercase; letter-spacing: 1px;">
                                Administrator Security Alert
                            </p>
                        </td>
                    </tr>

                    <!-- Main Body -->
                    <tr>
                        <td style="padding: 36px 32px;">
                            <div style="display: inline-block; padding: 4px 12px; background-color: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.4); border-radius: 9999px; margin-bottom: 16px;">
                                <span style="font-size: 11px; font-weight: 700; color: #34d399; text-transform: uppercase; letter-spacing: 0.5px;">
                                    Security Update Confirmed
                                </span>
                            </div>

                            <h2 style="margin: 0 0 14px 0; font-size: 20px; font-weight: 700; color: #ffffff;">
                                Administrator Password Changed
                            </h2>
                            <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #94a3b8;">
                                Hello {{ $adminName }}, the password for your CashBook One administrator account was successfully changed. All other active sessions have been invalidated as a security precaution.
                            </p>

                            <!-- Event Metadata Box -->
                            <div style="background-color: #020617; border-radius: 10px; padding: 18px 20px; margin-bottom: 24px; border: 1px solid #1e293b;">
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="font-size: 13px; color: #cbd5e1;">
                                    <tr>
                                        <td style="padding-bottom: 8px; color: #64748b; width: 110px;">Timestamp:</td>
                                        <td style="padding-bottom: 8px; font-weight: 600; color: #f1f5f9;">{{ $changedAt }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding-bottom: 8px; color: #64748b;">IP Address:</td>
                                        <td style="padding-bottom: 8px; font-family: monospace; color: #38bdf8;">{{ $ipAddress }}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #64748b;">Device/Client:</td>
                                        <td style="color: #94a3b8; font-size: 12px;">{{ Str::limit($userAgent, 50) }}</td>
                                    </tr>
                                </table>
                            </div>

                            <!-- Alert Warning -->
                            <div style="background-color: rgba(239, 68, 68, 0.1); border-left: 4px solid #ef4444; border-radius: 6px; padding: 14px 16px;">
                                <p style="margin: 0; font-size: 12px; color: #fca5a5; line-height: 1.5;">
                                    <strong>Did not authorize this change?</strong> If you did not make this change, your credentials may have been compromised. Please immediately use the Forgot Password flow to reset your credentials or contact the Lead Super Administrator.
                                </p>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #020617; padding: 24px 32px; text-align: center; border-top: 1px solid #1e293b;">
                            <p style="margin: 0; font-size: 11px; color: #475569;">
                                &copy; {{ date('Y') }} CashBook One &bull; Barak Websoft Security Infrastructure
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
