@component('mail::message')
# Hello {{ $notifiable->firstname }}!

Thank you for registering with {{ config('app.name') }}.

Please click the button below to verify your email address.

@component('mail::button', ['url' => $verificationUrl])
Verify Email Address
@endcomponent

This verification link will expire in 60 minutes.

If you did not create an account, no further action is required.

Thanks,<br>
{{ config('app.name') }}
@endcomponent