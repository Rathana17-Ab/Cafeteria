{{ __('Hi :name,', ['name' => $name]) }}

{{ __('We received a request to reset the password for your Cafeteria account (:email).', ['email' => $email]) }}

{{ __('Reset your password using the link below:') }}
{{ $url }}

{{ __('This password reset link will expire in :count minutes.', ['count' => $expireMinutes]) }}

{{ __('If you did not request a password reset, no further action is required.') }}

{{ __('University Cafeteria') }}
