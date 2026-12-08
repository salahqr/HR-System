<!doctype html>
<html lang="en">
<body style="margin:0;padding:32px;background:#f3f6fa;color:#17212f;font-family:Arial,sans-serif">
  <main style="max-width:560px;margin:auto;padding:32px;background:#fff;border:1px solid #e2e8ef;border-radius:16px">
    <p style="margin:0 0 10px;color:#47709d;font-size:12px;font-weight:700;letter-spacing:.12em">PresenceHR · ACCOUNT SECURITY</p>
    <h1 style="margin:0 0 18px;font-size:24px">Reset your password</h1>
    <p>Hello {{ $employeeName }},</p>
    <p>An administrator requested a password reset for your PresenceHR account. Use this code within five minutes:</p>
    <p style="margin:24px 0;padding:16px;background:#f3f6fa;border-radius:10px;text-align:center;font-size:30px;font-weight:700;letter-spacing:.2em">{{ $resetCode }}</p>
    <p style="margin:28px 0">
      <a href="{{ $resetUrl }}" style="display:inline-block;padding:12px 18px;background:#245a91;color:#fff;border-radius:8px;text-decoration:none;font-weight:700">Choose a new password</a>
    </p>
    <p style="color:#566579;font-size:13px">If you did not expect this request, do not share the code and contact your PresenceHR administrator.</p>
  </main>
</body>
</html>
