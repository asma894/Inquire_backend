<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Reset Password — AdminView</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #0f1117;
            color: #e2e8f0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .card {
            background: #1a1d27;
            border: 1px solid #2a2d3a;
            border-radius: 20px;
            padding: 40px 36px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 24px 48px rgba(0,0,0,.4);
        }

        .logo {
            width: 52px; height: 52px;
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 24px;
            font-size: 22px; font-weight: 800; color: #fff;
            box-shadow: 0 8px 24px rgba(59,130,246,.35);
        }

        h1 {
            font-size: 22px; font-weight: 700;
            text-align: center; color: #f1f5f9;
            margin-bottom: 8px;
        }

        p.sub {
            font-size: 14px; color: #64748b;
            text-align: center; line-height: 1.6;
            margin-bottom: 32px;
        }

        .field { margin-bottom: 18px; }

        label {
            display: block;
            font-size: 11px; font-weight: 600;
            letter-spacing: .8px; color: #64748b;
            text-transform: uppercase; margin-bottom: 7px;
        }

        input {
            width: 100%; height: 48px;
            background: #0f1117;
            border: 1px solid #2a2d3a;
            border-radius: 12px;
            padding: 0 16px;
            font-size: 14px; color: #e2e8f0;
            outline: none;
            transition: border-color .2s;
        }

        input:focus { border-color: #3b82f6; }

        button {
            width: 100%; height: 50px;
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            border: none; border-radius: 14px;
            font-size: 15px; font-weight: 600; color: #fff;
            cursor: pointer; margin-top: 8px;
            transition: opacity .2s, transform .1s;
        }
        button:hover  { opacity: .9; }
        button:active { transform: scale(.98); }

        .error {
            background: rgba(239,68,68,.08);
            border: 1px solid rgba(239,68,68,.2);
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 13px; color: #f87171;
            margin-bottom: 18px;
        }

        /* ── Success state ── */
        .success-wrap { text-align: center; }

        .check-icon {
            width: 72px; height: 72px;
            background: rgba(16,185,129,.1);
            border: 1.5px solid rgba(16,185,129,.25);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 24px;
            font-size: 32px;
        }

        .success-wrap h1 { margin-bottom: 10px; }

        .success-wrap p {
            font-size: 14px; color: #64748b;
            line-height: 1.7; margin-bottom: 28px;
        }

        .tip {
            background: #1e2130;
            border: 1px solid #2a2d3a;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 12px; color: #64748b;
            display: flex; align-items: center; gap: 10px;
            margin-top: 20px; text-align: left;
        }
    </style>
</head>
<body>
<div class="card">

    {{-- ── Success state ── --}}
    @if(!empty($success))
    <div class="success-wrap">
        <div class="check-icon">✅</div>
        <h1>Password updated!</h1>
        <p>Your password has been reset successfully.<br>You can now sign in to the app with your new password.</p>
        <div class="tip">
            ℹ️ &nbsp;Go back to the AdminView app and sign in with your new password.
        </div>
    </div>

    {{-- ── Reset form ── --}}
    @else
    <div class="logo">A</div>
    <h1>Set new password</h1>
    <p class="sub">Choose a strong password for your<br>AdminView account.</p>

    @if($errors->any())
    <div class="error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ url('/reset-password') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}" />

        <div class="field">
            <label>Email address</label>
            <input type="email" name="email"
                   value="{{ old('email', $email) }}"
                   placeholder="you@example.com" required />
        </div>

        <div class="field">
            <label>New password</label>
            <input type="password" name="password"
                   placeholder="Min. 8 characters" required minlength="8" />
        </div>

        <div class="field">
            <label>Confirm new password</label>
            <input type="password" name="password_confirmation"
                   placeholder="Repeat password" required minlength="8" />
        </div>

        <button type="submit">Reset Password</button>
    </form>
    @endif

</div>
</body>
</html>