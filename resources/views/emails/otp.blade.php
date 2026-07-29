<x-mail::message>
# Your Verification Code

Use the code below to complete your verification. This code is valid for **10 minutes**.

<x-mail::panel>
# {{ $otp }}
</x-mail::panel>

If you did not request this code, you can safely ignore this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
