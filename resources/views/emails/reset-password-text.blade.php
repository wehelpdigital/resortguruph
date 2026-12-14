{{ $name !== '' ? 'Hi ' . $name . ',' : 'Hi,' }}

Someone asked to reset the password of your {{ $site }} account. Open this link to choose a new one. It works once and expires in {{ $minutes }} minutes.

{{ $url }}

If you did not ask for this, you can ignore this email. Your password stays the same.

{{ $site }}
