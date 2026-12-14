<!DOCTYPE html>
<html>
<body style="font-family: Arial, Helvetica, sans-serif; background:#0f172a; color:#e2e8f0; padding:24px;">
    <div style="max-width:560px; margin:0 auto; background:#1e293b; border-radius:12px; padding:24px;">
        <h2 style="color:#ffffff; margin-top:0;">{{ __('auth.reset_password_heading') }}</h2>

        <p style="font-size:14px; line-height:1.6; color:#cbd5e1;">
            {{ __('auth.reset_password_body', ['name' => $member->name]) }}
        </p>

        <p style="text-align:center; margin:28px 0;">
            <a href="{{ $resetUrl }}" style="display:inline-block; background:#2563eb; color:#ffffff; text-decoration:none; font-weight:bold; font-size:14px; padding:12px 28px; border-radius:8px;">
                {{ __('auth.reset_password_button') }}
            </a>
        </p>

        <p style="font-size:12px; color:#64748b; word-break:break-all;">
            {{ $resetUrl }}
        </p>

        <p style="font-size:12px; color:#64748b; margin-top:24px; border-top:1px solid #334155; padding-top:16px;">
            {{ __('auth.reset_password_ignore') }}
        </p>
    </div>
</body>
</html>
