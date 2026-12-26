<?php

use Illuminate\Foundation\Vite;
use Illuminate\Support\Str;

/**
 * The desktop "On this page" list (<nav … data-toc> … </nav>) of a page.
 */
function desktopToc(string $html): string
{
    return Str::betweenFirst($html, 'data-toc>', '</nav>');
}

/**
 * The slim sticky bar (<div class="legal-bar" … </nav>) of a page.
 */
function slimBar(string $html): string
{
    return Str::betweenFirst($html, '<div class="legal-bar" data-legal-bar inert>', '</nav>');
}

/**
 * @return array<int, string>
 */
function speculationUrls(string $html): array
{
    $json = json_decode(trim(Str::betweenFirst($html, '<script type="speculationrules">', '</script>')), true);

    return $json['prerender'][0]['urls'];
}

test('the table of contents has one short item per section, each pointing at a section that exists', function (string $routeName, string $sectionsKey, string $locale) {
    $html = $this->withSession(['locale' => $locale])->get(route($routeName))->assertOk()->getContent();
    $sections = trans($sectionsKey, [], $locale);
    $toc = desktopToc($html);

    expect(substr_count($toc, 'data-toc-link'))->toBe(count($sections))
        ->and(substr_count($html, '<section id="section-'))->toBe(count($sections));

    foreach ($sections as $index => $section) {
        $anchor = 'section-'.($index + 1);

        expect($toc)->toContain('href="#'.$anchor.'"')
            ->toContain('>'.e($section['toc']).'</a>')
            ->and($html)->toContain('<section id="'.$anchor.'"')
            // the headings keep their numbers and full titles, the list does not
            ->toContain('<h2>'.e($section['heading']).'</h2>')
            ->and($section['toc'])->not->toMatch('/^\d/');
    }
})->with([
    'terms' => ['terms', 'terms.terms_sections'],
    'privacy' => ['privacy', 'privacy.privacy_sections'],
])->with(['en', 'ar']);

test('the terms list uses the agreed short labels', function () {
    expect(array_column(__('terms.terms_sections'), 'toc'))->toBe([
        'About Aurie', 'Your account', 'Acceptable use', 'Projects and content', 'AI assistant', 'Simulated deployment',
        'Suspension', 'Availability', 'Liability', 'Changes to these terms', 'Contact',
    ]);
});

test('the table of contents is a timeline: one current item with a filled plum dot, items above it marked read', function (string $routeName) {
    $html = $this->get(route($routeName))->getContent();
    $toc = desktopToc($html);

    // Markup: a timeline list of links, the first one current, none read before any scrolling
    expect(substr_count($toc, 'aria-current="location"'))->toBe(1)
        ->and($toc)->toMatch('#href="\#section-1" data-toc-link class="legal-timeline__link"\s+aria-current="location"#')
        ->toContain('<ol class="legal-timeline mt-2" data-toc-timeline>')
        ->not->toContain('data-read')
        ->not->toContain('border-s-2')
        // Styles: the line and dots on the start side, filled plum dot + darker medium text for the current item
        ->and($html)->toContain('inset-inline-start: calc(0.375rem - 0.5px);')
        ->toContain(".legal-timeline__link[aria-current=\"location\"]::before {\n            border-color: #502D55;\n            background: #502D55;")
        ->toContain(".legal-timeline__link[aria-current=\"location\"] {\n            font-weight: 500;\n            color: #2B1730;")
        ->toContain('.legal-timeline__link[data-read] {')
        ->toContain('.legal-timeline__link:hover {')
        // The script marks the items above the current one as read, on the desktop timeline only
        ->toContain("link.toggleAttribute('data-read', order(link.hash) < current);")
        ->toContain("if (link.closest('[data-toc-timeline]')) {");
})->with(['terms', 'privacy']);

test('the table of contents highlights with IntersectionObserver and scrolls smoothly unless motion is reduced', function () {
    $html = $this->get(route('terms'))->getContent();

    expect($html)->toContain('new IntersectionObserver(pick')
        ->toContain("behavior: reduced ? 'auto' : 'smooth'")
        ->toContain('history.pushState(null, \'\', link.hash)')
        ->toContain('<p class="text-[11px] font-medium text-[#6E5B70]">'.__('terms.on_this_page').'</p>');
});

test('contact has no table of contents, and keeps its working form', function () {
    $html = $this->get(route('contact'))->assertOk()->getContent();

    expect($html)->not->toContain('data-toc')
        ->toContain('name="_token"')
        ->toContain('action="'.route('contact.store').'"');
});

test('every legal page has the slim bar with the title and the three icon links, the current one highlighted', function (string $routeName, int $index, string $locale) {
    $html = $this->withSession(['locale' => $locale])->get(route($routeName))->getContent();
    $bar = slimBar($html);

    expect($html)->toContain('<div class="legal-bar-slot">')
        ->toContain('position: sticky;')
        ->toContain('top: 4rem;')
        ->toContain('height: 3rem;')
        ->not->toContain('box-shadow: 0 6px 16px -10px')
        ->toContain('.legal-bar__link[aria-current="page"] {')
        ->toContain('color: #F6DBC0;')
        ->and(substr_count($bar, 'data-legal-bar-link='))->toBe(3)
        ->and(substr_count($bar, 'aria-current="page"'))->toBe(1)
        ->and($bar)->toMatch('#data-legal-bar-link="'.$index.'"[^>]*aria-current="page"#')
        ->toContain('<p class="truncate text-sm font-medium text-[#F8F4E9]">')
        ->not->toContain(__('terms.last_updated'))
        ->not->toContain(__('terms.breadcrumb'));
})->with([['terms', 0], ['privacy', 1], ['contact', 2]])->with(['en', 'ar']);

test('the slim bar shows only once the hero and its hanging tab are behind it, and stays out of the tab order while hidden', function () {
    $html = $this->get(route('privacy'))->getContent();

    expect($html)->not->toContain('window.scrollY > 80')
        ->toContain("const slot = document.querySelector('[data-legal-nav-slot]');")
        ->toContain("slot?.querySelector('[data-legal-bubble]')")
        ->toContain('const show = hangBottom <= bar.parentElement.getBoundingClientRect().top + bar.offsetHeight;')
        // A solid dark header in the page header's colours: nothing scrolling under it shows through
        ->toContain('sticky top-0 z-50 bg-[linear-gradient(90deg,#3D2143_0%,#2A1630_72%)] rtl:bg-[linear-gradient(270deg,#3D2143_0%,#2A1630_72%)]')
        ->toContain('data-header-dark')
        ->toContain('{ passive: true }')
        ->toContain('bar.inert = ! show;')
        ->toContain('transition: opacity 150ms ease')
        ->toContain('inset-inline: 0;');
});

test('the speculation rules prerender only the other two legal pages, keeping where the learner came from', function (string $routeName, array $others) {
    $html = $this->get(route($routeName, ['from' => 'dashboard']))->getContent();

    expect(speculationUrls($html))->toBe(array_map(fn (string $other) => route($other, ['from' => 'dashboard']), $others))
        ->toHaveCount(2)
        ->and($html)->toContain('"eagerness":"moderate"')
        // GET pages only: the rules never name the form's POST action or the language switch
        ->and(Str::betweenFirst($html, '<script type="speculationrules">', '</script>'))->not->toContain('language');
})->with([
    'terms' => ['terms', ['privacy', 'contact']],
    'privacy' => ['privacy', ['terms', 'contact']],
    'contact' => ['contact', ['terms', 'privacy']],
]);

test('only the legal pages have speculation rules and the slim bar', function () {
    $this->get(route('welcome'))->assertDontSee('speculationrules', false)->assertDontSee('data-legal-bar', false);
    $this->get(route('login'))->assertDontSee('speculationrules', false)->assertDontSee('data-legal-bar', false);
});

test('the legal pages use view transitions, load no alpine bundle and only the font of their language', function () {
    $english = $this->get(route('terms'))->getContent();
    $arabic = $this->withSession(['locale' => 'ar'])->get(route('terms'))->getContent();
    $vite = app(Vite::class);
    // every font family that the built stylesheets of a page load
    $fontFamilies = function (string $html): array {
        preg_match_all('#<link rel="stylesheet" href="[^"]*/(build/assets/[^"]+\.css)"#', $html, $sheets);
        $css = implode('', array_map(fn (string $path): string => file_get_contents(public_path($path)), $sheets[1]));
        preg_match_all('/@font-face\s*\{[^}]*font-family:\s*["\']?([^;"\'}]+)/', $css, $families);

        return array_values(array_unique($families[1]));
    };

    expect($english)->toContain('@view-transition')
        ->toContain('navigation: auto;')
        ->toContain('view-transition-name: legal-hero;')
        ->not->toContain('resources/js/app.js')
        ->not->toContain('x-data')
        ->and($fontFamilies($english))->toContain('Inter')->not->toContain('Tajawal')
        ->and($english)->toContain($vite->asset('resources/fonts/legal-en.css'))->not->toContain($vite->asset('resources/fonts/legal-ar.css'))
        ->and($fontFamilies($arabic))->toContain('Tajawal')->not->toContain('Inter')
        ->and($arabic)->toContain($vite->asset('resources/fonts/legal-ar.css'))->not->toContain($vite->asset('resources/fonts/legal-en.css'));
});

test('hero, tab nav, table of contents and content share one centred container', function () {
    $html = $this->get(route('terms'))->getContent();

    expect($html)->toContain('max-width: 70rem;')
        ->toContain('margin-inline: auto;')
        ->toContain('padding-inline: 1.5rem;')
        ->toContain('<div class="legal-container pt-10 pb-10 lg:pt-14 lg:pb-12">')
        ->toContain('<div class="legal-container" data-legal-nav-slot>')
        ->toContain('legal-container pt-14 pb-12 lg:pt-16 lg:pb-16 min-[900px]:grid')
        ->and(substr_count(Str::betweenFirst($html, '<main', '</main>'), 'max-w-6xl'))->toBe(0);
});

test('a prerendered page waits until it is shown before running the tab slide', function () {
    expect($this->get(route('terms'))->getContent())
        ->toContain("document.prerendering ? document.addEventListener('prerenderingchange', run, { once: true }) : run()");
});

test('the language switch and the dashboard back link keep working on the legal pages', function () {
    $this->from(route('privacy', ['from' => 'dashboard']))
        ->get(route('language.switch', ['locale' => 'ar']))
        ->assertRedirect(route('privacy', ['from' => 'dashboard']));

    $html = $this->withSession(['locale' => 'ar'])->get(route('privacy', ['from' => 'dashboard']))->getContent();

    expect($html)->toContain('<html lang="ar" dir="rtl">')
        ->toContain('href="'.route('dashboard').'" class="hover:text-[#F6DBC0] transition-colors" data-breadcrumb-origin="dashboard"');
});
