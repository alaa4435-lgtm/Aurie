<x-mail::layout>
{{-- Header: the Aurie wordmark --}}
<x-slot:header>
<x-mail::header :url="url('/')">
Aurie
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer: year and a link to the site --}}
<x-slot:footer>
<x-mail::footer>
© {{ date('Y') }} Aurie · [{{ __('emails.footer_link') }}]({{ url('/') }})
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
