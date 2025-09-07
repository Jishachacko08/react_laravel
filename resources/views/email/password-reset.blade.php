<!DOCTYPE html>
<html>
<head>
    <title>Password Reset</title>
</head>
<body>
    <h1>Password Reset Request</h1>
    <p>You are receiving this email because we received a password reset request for your account.</p>
    <p>
        <a href="{{ url('reset-password', $token) }}?email={{ urlencode($notifiable->email) }}">Reset Password</a>
    </p>
    <p>This password reset link will expire in {{ config('auth.passwords.' . config('auth.defaults.passwords') . '.expire') }} minutes.</p>
    <p>If you did not request a password reset, no further action is required.</p>
    <p>Regards,<br>RentManager</p>
</body>
</html>