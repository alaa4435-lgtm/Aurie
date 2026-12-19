<?php

use App\Models\User;
use Illuminate\Support\Str;

test('document pages use the shared site header and footer, not the login layout', function (string $routeName) {
    $this->get(route($routeName))
        ->assertOk()
        ->assertSee('class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-6 lg:px-10"', false)
        ->assertSee('<footer', false)
        ->assertDontSee('code-window', false)
        ->assertDontSee('cdn.tailwindcss.com', false);
})->with(['terms', 'privacy', 'contact']);

test('document tabs mark the current page', function (string $routeName) {
    $html = $this->get(route($routeName))->getContent();

    expect($html)
        ->toMatch('#href="'.preg_quote(route($routeName), '#').'" class="legal-nav__tab"[^>]*aria-current="page"#')
        // The breadcrumb, the active hero tab and the active slim-bar icon (attributes only, not the CSS selector).
        ->and(preg_match_all('/\saria-current="page"/', $html))->toBe(3);
})->with(['terms', 'privacy', 'contact']);

test('terms and privacy list every section under on this page', function (string $routeName, string $sectionsKey) {
    $sections = __($sectionsKey);

    $response = $this->get(route($routeName))
        ->assertSee(__('terms.on_this_page'))
        ->assertSee(__('terms.last_updated'));

    foreach ($sections as $index => $section) {
        $anchor = 'section-'.($index + 1);

        $response->assertSee('href="#'.$anchor.'"', false)
            ->assertSee('id="'.$anchor.'"', false);
    }
})->with([
    'terms' => ['terms', 'terms.terms_sections'],
    'privacy' => ['privacy', 'privacy.privacy_sections'],
]);

test('the contact page has no on this page list', function () {
    $this->get(route('contact'))->assertDontSee(__('terms.on_this_page'));
});

test('guests get a log in link and signed-in users get their menu', function () {
    $this->get(route('terms'))->assertSee('href="'.route('login').'"', false);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('terms'))
        ->assertSee('href="'.route('profile.edit').'"', false);
});

test('document pages render in arabic', function () {
    $this->withSession(['locale' => 'ar'])
        ->get(route('privacy'))
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('في هذه الصفحة')
        ->assertSee('سياسة الخصوصية');
});

test('long documents open their section list from a floating "Contents" pill on narrow screens', function (string $routeName) {
    $html = $this->get(route($routeName))->getContent();

    // The pill: a button that controls the sheet, hidden from 900px up, fixed on the start side
    expect($html)
        ->toMatch('#<button type="button" data-toc-fab aria-haspopup="dialog" aria-expanded="false" aria-controls="toc-sheet"[^>]*class="fixed [^"]*start-4[^"]*min-\[900px\]:hidden"#')
        ->toContain(__('terms.contents'))
        // The sheet: a closed native dialog with a close handle and the same items as links
        ->toMatch('#<dialog id="toc-sheet" class="legal-sheet" aria-labelledby="toc-sheet-title" data-toc-sheet>#')
        ->not->toContain('data-toc-sheet open')
        ->toContain('data-toc-sheet-close aria-label="'.__('terms.close_contents').'"')
        ->not->toContain('data-toc-mobile');

    $sheet = Str::betweenFirst($html, 'data-toc-sheet>', '</dialog>');

    expect(substr_count($sheet, 'data-toc-link'))->toBe(count(__($routeName.'.'.$routeName.'_sections')))
        ->and(substr_count($sheet, 'aria-current="location"'))->toBe(1)
        ->and($sheet)->toMatch('#href="\#section-1"[^>]*aria-current="location"#')
        ->and(substr_count($html, 'href="#section-1"'))->toBe(2);
})->with(['terms', 'privacy']);

test('the desktop section list is unchanged and shows from 900px', function () {
    $html = $this->get(route('terms'))->getContent();

    expect($html)
        ->toContain('<aside class="sticky top-[7.5rem] -mx-1 hidden h-[calc(100dvh-9.5rem)] self-start overflow-y-auto p-1 min-[900px]:block" data-toc-aside>')
        ->toContain('<nav aria-label="'.__('terms.on_this_page').'" class="flex h-full flex-col" data-toc>')
        ->toContain('min-[900px]:grid min-[900px]:grid-cols-[13rem_minmax(0,1fr)] min-[900px]:gap-14');
});

test('the side list fills the screen height under the slim bar, its items spread down to the last one', function () {
    $html = $this->get(route('privacy'))->getContent();

    expect($html)
        // The sticky column is as tall as the screen below the bar (2rem air), and scrolls on a very short screen
        ->toContain('<aside class="sticky top-[7.5rem] -mx-1 hidden h-[calc(100dvh-9.5rem)] self-start overflow-y-auto p-1 min-[900px]:block" data-toc-aside>')
        ->toContain('<nav aria-label="'.__('terms.on_this_page').'" class="flex h-full flex-col" data-toc>')
        // The list fills it and spreads its rows evenly, the last one at the bottom, never closer than 0.75rem
        ->toContain("justify-content: space-between;\n            gap: 0.75rem;")
        ->toContain(".legal-timeline::before {\n            content: \"\";\n            position: absolute;\n            inset-block: 0.59rem;")
        ->and(Str::betweenFirst($html, '.legal-timeline__link {', '}'))->not->toContain('padding-block');
});

test('the contact page has no section list and no pill', function () {
    $this->get(route('contact'))->assertDontSee('data-toc-fab', false)->assertDontSee('<dialog id="toc-sheet"', false);
});

test('the arabic terms call the deployment section "النشر التجريبي"', function () {
    $this->withSession(['locale' => 'ar'])->get(route('terms'))
        ->assertSee('6. النشر التجريبي')
        ->assertSee('المحتويات')
        ->assertDontSee('المحاكى');
});

test('document pages keep anchors and focus clear of the sticky header and the slim bar', function () {
    $this->get(route('privacy'))
        ->assertSee('[&_section]:scroll-mt-[7.75rem]', false)
        ->assertSee('class="sticky top-[7.5rem] -mx-1 hidden h-[calc(100dvh-9.5rem)] self-start overflow-y-auto p-1 min-[900px]:block" data-toc-aside', false)
        ->assertDontSee('scroll-padding-top: 5.5rem;', false)
        ->assertSee('a:focus-visible', false)
        ->assertSee('@media (prefers-reduced-motion: no-preference)', false);
});

/**
 * The legal nav markup (<nav … data-legal-nav> … </nav>) of a page.
 */
function legalNav(string $html): string
{
    $start = strrpos(substr($html, 0, strpos($html, 'data-legal-nav ')), '<nav');

    return substr($html, $start, strpos($html, '</nav>', $start) - $start + 6);
}

test('the legal nav hangs from the bottom of the hero like a tab, on the start side', function () {
    $html = $this->get(route('privacy'))->getContent();
    $bandStart = strpos($html, '<div class="doc-band">');
    $slot = strpos($html, '<div class="legal-container" data-legal-nav-slot>');

    expect($html)->toContain('<div class="legal-container pt-10 pb-10 lg:pt-14 lg:pb-12">')
        ->not->toContain('md:justify-between')
        ->not->toContain('class="doc-tabs')
        // the circle hangs below the tab: the body starts a little lower
        ->toContain('pt-14 pb-12 lg:pt-16 lg:pb-16')
        ->and($slot)->toBeGreaterThan($bandStart)
        // the nav comes right after the hero closes (nothing between the hero and the tab)
        ->and(trim(substr($html, $slot - 40, 40)))->toEndWith('</div>');
});

test('the tab is the hero colour, longer, with curved joins, ivory icons and a plum circle with a white ring', function () {
    $html = $this->get(route('terms'))->getContent();

    expect($html)->toContain('--legal-hero: #2A1630;')
        ->toContain('background: var(--legal-hero);')
        ->toContain('border-radius: 0 0 1.75rem 1.75rem;')
        ->toContain('--legal-tab: 5rem;')
        ->toContain('.legal-nav::before')
        ->toContain('radial-gradient(circle at 0 100%, transparent')
        ->toContain('color: rgba(248, 244, 233, 0.75);')
        ->toContain('background: #502D55;')
        ->toContain('0 0 0 4px #FFFFFF')
        ->toContain('outline: 2px solid #F6DBC0;')
        ->not->toContain('background: #F8F4E9;');

    // the hero really ends in #2A1630 (so the tab joins it without a seam)
    expect($html)->toContain('radial-gradient(120% 120% at 0% 0%, #3D2143 0%, #2A1630 60%)');
});

test('contact matches the other legal pages: a line under the title, the same heading size and error colour', function () {
    $html = $this->get(route('contact'))->getContent();

    expect($html)->toContain('data-legal-lead>'.e(__('contact.hero_lead')).'</p>')
        ->toContain('text-xl font-bold leading-snug text-[#2B1730]')
        ->not->toContain('text-2xl sm:text-3xl font-bold')
        ->and(trans('contact.hero_lead', [], 'ar'))->not->toBe('contact.hero_lead');

    $this->from(route('contact'))->post(route('contact.store'), []);
    $this->get(route('contact'))
        ->assertSee('text-sm text-[#B91C1C]', false)
        ->assertDontSee('text-red-600', false);
});

test('the legal nav is icon only, with no logo, and marks the active tab', function (string $routeName, int $index) {
    $nav = legalNav($this->get(route($routeName))->getContent());

    expect($nav)->not->toContain('data-doc-home')
        ->not->toContain('Pacifico')
        ->and(substr_count($nav, 'data-legal-tab='))->toBe(3)
        ->and(substr_count($nav, '<svg class="h-5 w-5"'))->toBe(3)
        ->and(substr_count($nav, 'aria-current="page"'))->toBe(1)
        ->and($nav)->toContain('data-active="'.$index.'"')
        ->toContain('--legal-i: '.$index.';')
        ->toContain('--legal-count: 3;')
        ->toContain('data-legal-bubble')
        ->toMatch('#data-legal-tab="'.$index.'"[^>]*aria-current="page"#')
        // icon only: no visible text inside the links
        ->not->toMatch('#<a [^>]*class="legal-nav__tab"[^>]*>\s*[^<\s]#');
})->with([['terms', 0], ['privacy', 1], ['contact', 2]]);

test('every icon link has an aria-label and a tooltip from the lang files', function (string $locale) {
    $nav = legalNav($this->withSession(['locale' => $locale])->get(route('terms'))->getContent());

    foreach (['terms.terms_title', 'privacy.privacy_title', 'contact.contact_title'] as $key) {
        $label = e(trans($key, [], $locale));
        expect($nav)->toContain('aria-label="'.$label.'" title="'.$label.'"');
    }

    expect($nav)->toContain('aria-label="'.e(trans('terms.legal_nav', [], $locale)).'"');
})->with(['en', 'ar']);

test('the legal nav keeps where the learner came from', function () {
    $nav = legalNav($this->get(route('terms', ['from' => 'login']))->getContent());

    expect($nav)->toContain('href="'.route('privacy', ['from' => 'login']).'"')
        ->toContain('href="'.route('contact', ['from' => 'login']).'"');
});

test('the bubble is placed with css variables, the notch is css only, and rtl flips the slide', function () {
    $html = $this->get(route('terms'))->getContent();

    expect($html)->toContain('@property --legal-i')
        ->toContain('--legal-tab: 5rem;')
        ->toContain('--legal-bar: 3.5rem;')
        ->toContain('[dir="rtl"] .legal-nav {')
        ->toContain('--legal-dir: -1;')
        ->toContain('inset-inline-start: calc(var(--legal-pad) + var(--legal-tab) / 2 - var(--legal-bubble) / 2);')
        ->toContain('transform: translateX(calc(var(--legal-i) * var(--legal-tab) * var(--legal-dir)));')
        ->toContain('mask: radial-gradient(ellipse')
        ->toContain('transition: --legal-i 350ms ease;')
        ->toContain('@media (prefers-reduced-motion: reduce)')
        ->toContain('.legal-nav__tab:focus-visible')
        ->not->toContain('<img');
});

test('the slide uses sessionStorage and skips the animation for reduced motion or no stored value', function () {
    $html = $this->get(route('privacy'))->getContent();

    expect($html)->toContain("const key = 'aurie.legalNav.previous';")
        ->toContain('sessionStorage.setItem(key, String(current))')
        ->toContain("window.matchMedia('(prefers-reduced-motion: reduce)').matches")
        ->toContain('from === current');
});

test('the legal nav appears only on the legal pages', function () {
    $this->get(route('welcome'))->assertDontSee('data-legal-nav', false);
    $this->get(route('login'))->assertDontSee('data-legal-nav', false);
});

test('document pages open with the deep purple title band', function (string $routeName) {
    $this->get(route($routeName))
        ->assertSee('<div class="doc-band">', false)
        ->assertSee('<h1 class="mt-4 text-4xl sm:text-5xl font-extrabold tracking-tight text-white">', false);
})->with(['terms', 'privacy', 'contact']);
