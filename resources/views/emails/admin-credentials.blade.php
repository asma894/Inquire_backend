{{-- resources/views/emails/admin-credentials.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Your Admin Credentials</title>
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
            <td style="background:#4f46e5;padding:36px 40px;text-align:center;">
              <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:-.3px;">
                {{ $appName }}
              </h1>
              <p style="margin:8px 0 0;color:#c7d2fe;font-size:14px;">Admin Panel Access</p>
            </td>
          </tr>

          {{-- Body --}}
          <tr>
            <td style="padding:40px;">
              <p style="margin:0 0 8px;font-size:15px;color:#374151;">
                Hello <strong>{{ $userName }}</strong>,
              </p>
              <p style="margin:0 0 28px;font-size:14px;color:#6b7280;line-height:1.6;">
                A super-admin has created an account for you on <strong>{{ $appName }}</strong>.
                Below are your login credentials. Please keep them safe and
                change your password after your first login.
              </p>

              {{-- Credentials box --}}
              <table width="100%" cellpadding="0" cellspacing="0"
                     style="background:#f8fafc;border:1px solid #e2e8f0;
                            border-radius:8px;margin-bottom:28px;">
                <tr>
                  <td style="padding:20px 24px;">

                    <table width="100%" cellpadding="0" cellspacing="0">
                      <tr>
                        <td style="padding:8px 0;border-bottom:1px solid #e2e8f0;">
                          <span style="font-size:12px;color:#9ca3af;text-transform:uppercase;
                                       letter-spacing:.6px;font-weight:600;">Role</span><br/>
                          <span style="font-size:15px;color:#1e293b;font-weight:600;
                                       text-transform:capitalize;">{{ $userRole }}</span>
                        </td>
                      </tr>
                      <tr>
                        <td style="padding:8px 0;border-bottom:1px solid #e2e8f0;">
                          <span style="font-size:12px;color:#9ca3af;text-transform:uppercase;
                                       letter-spacing:.6px;font-weight:600;">Email</span><br/>
                          <span style="font-size:15px;color:#1e293b;font-weight:600;">
                            {{ $userEmail }}
                          </span>
                        </td>
                      </tr>
                      <tr>
                        <td style="padding:8px 0;">
                          <span style="font-size:12px;color:#9ca3af;text-transform:uppercase;
                                       letter-spacing:.6px;font-weight:600;">Password</span><br/>
                          <pre style="margin:8px 0 0;padding:12px 14px;background:#eef2ff;border:1px solid #c7d2fe;
                                      border-radius:6px;font-size:16px;color:#312e81;font-weight:700;
                                      font-family:ui-monospace,Consolas,monospace;white-space:pre-wrap;
                                      word-break:break-all;">{{ $userPassword }}</pre>
                        </td>
                      </tr>
                    </table>

                  </td>
                </tr>
              </table>

              {{-- CTA --}}
              <table width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td align="center">
                    <a href="{{ $loginUrl }}"
                       style="display:inline-block;background:#4f46e5;color:#ffffff;
                              font-size:15px;font-weight:600;padding:14px 36px;
                              border-radius:8px;text-decoration:none;">
                      Log In to Admin Panel →
                    </a>
                  </td>
                </tr>
              </table>

              <p style="margin:28px 0 0;font-size:13px;color:#9ca3af;text-align:center;
                         line-height:1.6;">
                If you did not expect this email, please ignore it or contact your super-admin.<br/>
                Do <strong>not</strong> share your credentials with anyone.
              </p>
            </td>
          </tr>

          {{-- Footer --}}
          <tr>
            <td style="background:#f8fafc;padding:20px 40px;text-align:center;
                        border-top:1px solid #e2e8f0;">
              <p style="margin:0;font-size:12px;color:#9ca3af;">
                © {{ date('Y') }} {{ $appName }}. All rights reserved.
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>

</body>
</html>