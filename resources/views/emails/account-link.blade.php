{{--
    Aurie's account emails (verify email, reset password): greeting, one short line, one button,
    how long the link works, and what to do if the user did not ask for it.
    The Aurie wordmark is at the top of the card.
    Data: $kind ('verify' | 'reset'), $name, $url, $minutes. Built in App\Mail\AccountEmail.
--}}
<x-mail::message>
<x-mail::logo />

# {{ __('emails.greeting', ['name' => $name]) }}

{{ __("emails.$kind.intro") }}

<x-mail::button :url="$url">
{{ __("emails.$kind.button") }}
</x-mail::button>

{{ __('emails.expires', ['count' => $minutes]) }}

{{ __("emails.$kind.ignore") }}

{{ __('emails.signoff') }}<br>
{{ __('emails.team') }}

<x-slot:subcopy>
{{ __('emails.subcopy') }}<br>
<span class="break-all" dir="ltr">[{{ $url }}]({{ $url }})</span>
</x-slot:subcopy>
</x-mail::message>
