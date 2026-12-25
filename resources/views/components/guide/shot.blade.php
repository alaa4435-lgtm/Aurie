{{--
    One User Guide screenshot with what to look at drawn over it (App\Support\UserGuide): rings, or numbered markers.
    A button that opens it larger; the lightbox copies [data-guide-shot], so the rings come along. Used by /guide and the help
    sheet, which only add their own data attribute. Styles: .guide-shot in learner.css.
    The places are measured from the picture's left edge in both languages, so the picture itself is always left-to-right.
--}}
@props(['picture'])

<button type="button" dir="ltr" aria-haspopup="dialog" title="{{ __('guide.zoom_label') }}" {{ $attributes->class(['guide-shot', 'guide-shot--phone' => $picture['width'] < $picture['height']]) }}>
    <span class="guide-shot__picture" style="--shot-width: {{ $picture['width'] }}; --shot-height: {{ $picture['height'] }}" data-guide-shot>
        <img src="{{ $picture['src'] }}" width="{{ $picture['width'] }}" height="{{ $picture['height'] }}" alt="{{ $picture['alt'] }}" loading="lazy" decoding="async" data-guide-image>
        @foreach ($picture['boxes'] as $box)
            @if ($picture['marked'])
                <span class="guide-shot__marker" style="{{ $box }}" aria-hidden="true"><span>{{ $loop->iteration }}</span></span>
            @else
                <span class="guide-shot__ring" style="{{ $box }}" aria-hidden="true"></span>
            @endif
        @endforeach
    </span>
    <span class="sr-only">{{ __('guide.zoom_label') }}</span>
</button>
