{{--
    The page name from <title>, on a browser tab (used by x-guide.browser and the "Your turn" result header).
    The guide script (updateTab) rewrites it while the learner edits the code.
    A <link rel="icon"> shows its picture on the tab, but only for the sample files in $tabIcons:
    any other name shows the plain page icon, like a real browser that cannot find the file
    (and the learner's text never becomes a URL this page loads).
--}}
@props(['srcdoc'])

@php
    preg_match('/<title\b[^>]*>(.*?)<\/title>/is', $srcdoc, $titleMatch);
    $pageTitle = isset($titleMatch[1]) ? trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($titleMatch[1]), ENT_QUOTES | ENT_HTML5))) : '';

    $tabIcons = collect(['icon.png', 'star.png', 'heart.png'])->mapWithKeys(fn (string $file): array => [$file => asset("images/guide/{$file}")]);
    $iconHref = null;

    preg_match_all('/<link\b[^>]*>/i', $srcdoc, $links);

    foreach ($links[0] as $link) {
        $rel = preg_match('/\brel\s*=\s*(["\'])(.*?)\1/i', $link, $relMatch) ? strtolower($relMatch[2]) : '';

        if (in_array('icon', preg_split('/\s+/', $rel), true)) {
            $iconHref = preg_match('/\bhref\s*=\s*(["\'])(.*?)\1/i', $link, $hrefMatch) ? trim($hrefMatch[2]) : '';
            break;
        }
    }

    $tabIcon = $iconHref !== null ? $tabIcons->get($iconHref) : null;
@endphp

<span {{ $attributes->merge(['class' => 'relative -mb-px flex min-w-0 items-center gap-1.5 rounded-t-lg border border-b-0 border-[#ECE4DC] bg-white px-3 py-1.5']) }}
    data-browser-tab data-untitled="{{ __('stages.untitled_page') }}" data-icons='@json($tabIcons)'>
    <img src="{{ $tabIcon ?? '' }}" alt="" aria-hidden="true" @class(['h-3.5 w-3.5 shrink-0', 'hidden' => ! $tabIcon]) data-browser-tab-icon>
    <svg @class(['h-3 w-3 shrink-0 text-[#935073]', 'hidden' => $tabIcon]) data-browser-tab-default-icon viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
    <span dir="auto" @class(['truncate text-xs font-medium', 'text-[#2B1730]' => $pageTitle !== '', 'italic text-[#6E5B70]' => $pageTitle === '']) data-browser-tab-text>{{ $pageTitle !== '' ? $pageTitle : __('stages.untitled_page') }}</span>
</span>
