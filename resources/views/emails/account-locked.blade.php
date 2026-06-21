<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Account Locked</title>
</head>
<body style="margin:0;padding:0;background:#f4f6f9;font-family:ui-sans-serif,system-ui,sans-serif;">

  <table width="100%" cellpadding="0" cellspacing="0" style="padding:40px 0;">
    <tr>
      <td align="center">
        <table width="600" cellpadding="0" cellspacing="0"
               style="background:#ffffff;border-radius:12px;overflow:hidden;
                      box-shadow:0 2px 12px rgba(0,0,0,.08);">

          {{-- Header --}}
          <tr>
            <td style="background:#dc2626;padding:36px 40px;text-align:center;">
              <div style="margin:0 0 12px;font-size:36px;">🔒</div>
              <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:-.3px;">
                Account Locked
              </h1>
              <p style="margin:8px 0 0;color:#fca5a5;font-size:14px;">{{ $appName }} Security Alert</p>
            </td>
          </tr>

          {{-- Body --}}
          <tr>
            <td style="padding:40px;">
              <p style="margin:0 0 8px;font-size:15px;color:#374151;">
                Hello <strong>{{ $lockedUser->name }}</strong>,
              </p>
              <p style="margin:0 0 24px;font-size:14px;color:#6b7280;line-height:1.6;">
                Your account (<strong>{{ $lockedUser->email }}</strong>) has been
                <strong>temporarily locked</strong> after 5 consecutive failed login attempts.
                This is an automated security measure to protect your account from unauthorized access.
              </p>

              {{-- Alert box --}}
              <table width="100%" cellpadding="0" cellspacing="0"
                     style="background:#fef2f2;border:1px solid #fecaca;border-left:4px solid #dc2626;
                            border-radius:8px;margin-bottom:28px;">
                <tr>
                  <td style="padding:16px 20px;">
                    <p style="margin:0 0 6px;font-size:13px;font-weight:600;color:#991b1b;
                               text-transform:uppercase;letter-spacing:.5px;">Incident Details</p>
                    <table width="100%" cellpadding="0" cellspacing="0">
                      <tr>
                        <td style="padding:4px 0;font-size:13px;color:#7f1d1d;">
                          <strong>IP Address:</strong> {{ $ip }}
                        </td>
                      </tr>
                      <tr>
                        <td style="padding:4px 0;font-size:13px;color:#7f1d1d;">
                          <strong>Time:</strong> {{ now()->format('M d, Y \a\t H:i T') }}
                        </td>
                      </tr>
                      <tr>
                        <td style="padding:4px 0;font-size:13px;color:#7f1d1d;">
                          <strong>Failed Attempts:</strong> 5 in the last 10 minutes
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>

              <p style="margin:0 0 28px;font-size:14px;color:#6b7280;line-height:1.6;">
                If <strong>this was you</strong> (forgot your password, etc.), click the button below
                to unlock your account. The link is valid for <strong>24 hours</strong>.
              </p>

              {{-- CTA --}}
              <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:28px;">
                <tr>
                  <td align="center">
                    <a href="{{ $unlockUrl }}"
                       style="display:inline-block;background:#16a34a;color:#ffffff;
                              font-size:15px;font-weight:600;padding:14px 36px;
                              border-radius:8px;text-decoration:none;">
                      ✓ Reactivate My Account
                    </a>
                  </td>
                </tr>
              </table>

              {{-- Security warning --}}
              <table width="100%" cellpadding="0" cellspacing="0"
                     style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;">
                <tr>
                  <td style="padding:16px 20px;">
                    <p style="margin:0 0 6px;font-size:13px;font-weight:600;color:#92400e;">
                      ⚠️ If this was NOT you
                    </p>
                    <p style="margin:0;font-size:13px;color:#78350f;line-height:1.5;">
                      Do <strong>not</strong> click the button above. Someone may be trying
                      to access your account. Contact your administrator immediately and
                      consider changing your password once you regain access.
                    </p>
                  </td>
                </tr>
              </table>

              <p style="margin:28px 0 0;font-size:12px;color:#9ca3af;text-align:center;line-height:1.6;">
                If the button doesn't work, copy and paste this link into your browser:<br/>
                <span style="color:#4f46e5;word-break:break-all;">{{ $unlockUrl }}</span>
              </p>
            </td>
          </tr>

          {{-- Footer --}}
          <tr>
            <td style="background:#f8fafc;padding:20px 40px;text-align:center;
                        border-top:1px solid #e2e8f0;">
              <p style="margin:0;font-size:12px;color:#9ca3af;">
                © {{ date('Y') }} {{ $appName }}. This is an automated security notification.
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>

</body>
</html>
