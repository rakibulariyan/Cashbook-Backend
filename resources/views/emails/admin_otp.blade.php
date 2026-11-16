<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $purposeTitle }} — CashBook One Admin</title>
</head>
<body style="margin: 0; padding: 0; background-color: #0b1329; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #f1f5f9;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #0b1329; padding: 40px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 520px; background-color: #0f172a; border-radius: 16px; border: 1px solid #1e293b; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5), 0 8px 10px -6px rgba(0, 0, 0, 0.5); overflow: hidden;">
                    <!-- Brand Header -->
                    <tr>
                        <td style="background-color: #013161; padding: 28px 32px; text-align: center; border-bottom: 2px solid #1688D4;">
                            <h1 style="margin: 0; font-size: 26px; font-weight: 800; color: #ffffff; letter-spacing: -0.5px;">
                                CashBook <span style="color: #10b981;">One</span>
                            </h1>
                            <p style="margin: 6px 0 0 0; font-size: 13px; color: #93c5fd; font-weight: 500; text-transform: uppercase; letter-spacing: 1px;">
                                Administrator Security Console
                            </p>
                        </td>
                    </tr>

                    <!-- Main Body -->
                    <tr>
                        <td style="padding: 36px 32px;">
                            <div style="display: inline-block; padding: 4px 12px; background-color: rgba(22, 136, 212, 0.15); border: 1px solid rgba(22, 136, 212, 0.4); border-radius: 9999px; margin-bottom: 16px;">
                                <span style="font-size: 11px; font-weight: 700; color: #38bdf8; text-transform: uppercase; letter-spacing: 0.5px;">
                                    {{ $purposeTitle }}
                                </span>
                            </div>

                            <h2 style="margin: 0 0 14px 0; font-size: 20px; font-weight: 700; color: #ffffff;">
                                Hello, {{ $adminName }}
                            </h2>
                            <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 1.6; color: #94a3b8;">
                                {{ $purposeDescription }} Enter the single-use authorization code below to complete this security challenge.
                            </p>

                            <!-- OTP Code Box -->
                            <div style="background-color: #020617; border-radius: 12px; padding: 22px; text-align: center; margin-bottom: 24px; border: 1px dashed #334155;">
                                <span style="font-size: 38px; font-weight: 800; letter-spacing: 10px; color: #10b981; font-family: 'Courier New', Courier, monospace; display: inline-block;">
                                    {{ $otp }}
                                </span>
                            </div>

                            <!-- Expiry & Single-Use Notice -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom: 24px;">
                                <tr>
                                    <td style="font-size: 13px; color: #cbd5e1; line-height: 1.5;">
                                        ⏱️ Valid for <strong>{{ $expiresInMinutes }} minutes</strong> &bull; Single-use only &bull; Max 5 attempts
                                    </td>
                                </tr>
                            </table>

                            <!-- Security Warning -->
                            <div style="background-color: rgba(239, 68, 68, 0.1); border-left: 4px solid #ef4444; border-radius: 6px; padding: 14px 16px;">
                                <p style="margin: 0; font-size: 12px; color: #fca5a5; line-height: 1.5;">
                                    <strong>Strict Security Warning:</strong> Never disclose this verification code to anyone. CashBook One administrators and staff will NEVER ask for this code. If you did not initiate this request, someone may be attempting to access your administrator account. Please immediately review your account security.
                                </p>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #020617; padding: 24px 32px; text-align: center; border-top: 1px solid #1e293b;">
                            <p style="margin: 0 0 6px 0; font-size: 12px; color: #64748b;">
                                Sent securely from <strong>Barak Websoft Security Infrastructure</strong>
                            </p>
                            <p style="margin: 0; font-size: 11px; color: #475569;">
                                &copy; {{ date('Y') }} CashBook One &bull; cashbook.barakwebsoft.com
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
