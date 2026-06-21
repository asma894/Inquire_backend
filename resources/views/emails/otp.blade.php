<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your AdminView Code</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: ui-sans-serif, system-ui, -apple-system, sans-serif; background: #F1F5F9; color: #1E293B; }
        .wrapper { max-width: 520px; margin: 40px auto; background: #FFFFFF; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 24px rgba(0,0,0,0.08); }
        .header { background: linear-gradient(135deg, #6366F1 0%, #4F46E5 100%); padding: 36px 40px 28px; text-align: center; }
        .header-logo { font-size: 22px; font-weight: 800; color: #FFFFFF; letter-spacing: -0.5px; }
        .header-logo span { color: #C7D2FE; }
        .body { padding: 36px 40px; }
        .greeting { font-size: 15px; color: #475569; line-height: 1.6; margin-bottom: 28px; }
        .label { font-size: 12px; font-weight: 600; color: #94A3B8; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 12px; }
        .otp-box { background: #F8FAFC; border: 2px solid #E2E8F0; border-radius: 12px; padding: 20px; text-align: center; margin-bottom: 24px; }
        .otp-code { font-size: 42px; font-weight: 800; letter-spacing: 10px; color: #4F46E5; font-variant-numeric: tabular-nums; }
        .expiry-note { font-size: 13px; color: #94A3B8; text-align: center; margin-bottom: 28px; }
        .expiry-note strong { color: #64748B; }
        .divider { border: none; border-top: 1px solid #F1F5F9; margin: 28px 0; }
        .security-note { background: #FFF7ED; border: 1px solid #FED7AA; border-radius: 10px; padding: 14px 16px; font-size: 13px; color: #9A3412; line-height: 1.5; }
        .footer { padding: 20px 40px 32px; text-align: center; }
        .footer-text { font-size: 12px; color: #CBD5E1; line-height: 1.6; }
        .footer-brand { font-size: 13px; font-weight: 600; color: #94A3B8; margin-bottom: 6px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <div class="header-logo">Admin<span>View</span></div>
        </div>

        <div class="body">
            <p class="greeting">
                @if ($type === 'email_verification')
                    Thanks for signing up! To activate your account, please enter the verification code below.
                @elseif ($type === 'password_reset')
                    We received a request to reset your password. Use the code below to continue.
                @else
                    A login attempt requires verification. Enter the code below to complete sign-in.
                @endif
            </p>

            <p class="label">Your verification code</p>

            <div class="otp-box">
                <div class="otp-code">{{ $otp }}</div>
            </div>

            <p class="expiry-note">
                This code expires in <strong>10 minutes</strong>. Do not share it with anyone.
            </p>

            <hr class="divider">

            <div class="security-note">
                ⚠️ If you did not request this code, you can safely ignore this email. Your account remains secure.
            </div>
        </div>

        <div class="footer">
            <p class="footer-brand">AdminView Team</p>
            <p class="footer-text">
                This is an automated message — please do not reply.<br>
                © {{ date('Y') }} AdminView. All rights reserved.
            </p>
        </div>
    </div>
</body>
</html>
