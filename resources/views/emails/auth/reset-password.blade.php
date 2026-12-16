<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Reset your Cafeteria password') }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #F3F5F4; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #0F172A; -webkit-font-smoothing: antialiased;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #F3F5F4; padding: 40px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 520px; width: 100%;">
                    <!-- Brand Header -->
                    <tr>
                        <td align="center" style="padding-bottom: 24px;">
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td style="background-color: #193738; color: #FFFFFF; border-radius: 9999px; padding: 8px 18px; font-size: 13px; font-weight: 700; letter-spacing: 0.04em;">
                                        ☕&nbsp;&nbsp;{{ __('UNIVERSITY CAFETERIA') }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Main Card -->
                    <tr>
                        <td style="background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 22px; padding: 38px 36px; box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);">
                            <h1 style="margin: 0 0 10px 0; font-size: 24px; line-height: 1.25; font-weight: 700; color: #111827; letter-spacing: -0.02em;">
                                {{ __('Reset your password') }}
                            </h1>

                            <p style="margin: 0 0 18px 0; font-size: 15px; line-height: 1.6; color: #475569;">
                                {{ __('Hi :name,', ['name' => $name]) }}
                            </p>

                            <p style="margin: 0 0 28px 0; font-size: 15px; line-height: 1.6; color: #475569;">
                                {{ __('We received a request to reset the password for your Cafeteria account (:email). Click the button below to set a new password.', ['email' => $email]) }}
                            </p>

                            <!-- CTA Pill Button -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-bottom: 28px;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $url }}" target="_blank" rel="noopener" style="display: inline-block; background-color: #193738; color: #FFFFFF; text-decoration: none; font-size: 14px; font-weight: 600; line-height: 1; padding: 15px 34px; border-radius: 9999px;">
                                            {{ __('Reset Password') }}
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <!-- Expiry & Security Note -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 14px; margin-bottom: 24px;">
                                <tr>
                                    <td style="padding: 14px 16px; font-size: 13px; line-height: 1.55; color: #475569;">
                                        {{ __('This password reset link will expire in :count minutes. If you did not request a password reset, you can safely ignore this email—your account remains secure.', ['count' => $expireMinutes]) }}
                                    </td>
                                </tr>
                            </table>

                            <!-- Fallback URL -->
                            <p style="margin: 0; padding-top: 18px; border-top: 1px solid #F1F5F9; font-size: 12px; line-height: 1.6; color: #64748B;">
                                {{ __('If the button above does not work, copy and paste this link into your browser:') }}<br>
                                <a href="{{ $url }}" target="_blank" rel="noopener" style="color: #193738; word-break: break-all; text-decoration: underline;">{{ $url }}</a>
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding-top: 22px; font-size: 12px; line-height: 1.5; color: #64748B;">
                            {{ __('Sent by University Cafeteria • Campus Ordering & Wallet') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
