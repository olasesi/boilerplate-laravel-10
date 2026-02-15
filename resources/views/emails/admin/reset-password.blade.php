@component('mail::message')
# Reset Your Admin Password

Hello {{ $user->firstname }},

You are receiving this email because we received a password reset request for your admin account.

@component('mail::button', ['url' => $resetUrl])
Reset Password
@endcomponent

This password reset link will expire in {{ config('auth.passwords.admins.expire') }} minutes.

If you did not request a password reset, no further action is required.

Thanks,<br>
{{ config('app.name') }}
@endcomponent