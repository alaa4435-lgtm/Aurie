{{-- What the numbered markers of a User Guide screenshot stand for (x-guide.shot); /guide and the help sheet --}}
@props(['lines'])

<ol {{ $attributes->class('guide-legend') }} role="list" data-guide-legend>
    @foreach ($lines as $line)
        <li><span class="guide-legend__number" aria-hidden="true">{{ $loop->iteration }}</span><span>{{ \App\Support\UserGuide::text($line) }}</span></li>
    @endforeach
</ol>
