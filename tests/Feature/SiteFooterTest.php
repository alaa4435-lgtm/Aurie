<?php

beforeEach(function () {
    $this->withoutVite();
});

/** The site footer's markup on the given page. */
function siteFooter(string $html): string
{
    $start = strpos($html, '<footer');

    return substr($html, $start, strpos($html, '</footer>', $start) - $start);
}

it('links the guide as "Guide" in both footers and languages', function (string $locale, string $label) {
    app()->setLocale($locale);

    expect(__('guide.footer_link'))->toBe($label)
        ->and(siteFooter($this->withSession(['locale' => $locale])->get(route('welcome'))->getContent()))
        ->toContain('>'.$label.'</a>');
})->with([['en', 'Guide'], ['ar', 'الدليل']]);

it('shows the GitHub repository and the email next to the copyright, opening GitHub in a new tab', function () {
    config(['app.contact_email' => 'aurie.web@gmail.com']);
    $footer = siteFooter($this->get(route('terms'))->getContent());

    expect($footer)->toContain('href="https://github.com/alaa4435-lgtm/Aurie" target="_blank" rel="noopener noreferrer" aria-label="'.__('footer.github').'"')
        ->toContain('href="mailto:aurie.web@gmail.com" aria-label="'.__('footer.email').'"')
        ->and(strpos($footer, '&copy;'))->toBeLessThan(strpos($footer, 'data-footer-github'));
});

it('uses ivory text, white headings and a peach hover in the site footer, no peach body text', function () {
    $footer = siteFooter($this->get(route('welcome'))->getContent());

    expect($footer)->toContain('<h2 class="text-sm font-semibold text-white">')
        ->toContain('text-[#F8F4E9]/85 transition-colors hover:text-[#F6DBC0]')
        ->toContain('<p class="text-[#F8F4E9]/70">&copy;')
        ->not->toContain('text-[#F6DBC0]/70');
});

it('gives the Aurie email as the contact on the terms and privacy pages', function (string $locale) {
    foreach (['terms', 'privacy'] as $page) {
        $this->withSession(['locale' => $locale])->get(route($page))
            ->assertSee('aurie.web@gmail.com')
            ->assertDontSee('ao301057');
    }
})->with(['en', 'ar']);

it('paints the sticky legal bar like the dark page header, mirrored in Arabic', function () {
    expect($this->get(route('terms'))->getContent())
        ->toContain('background: linear-gradient(90deg, #3D2143 0%, #2A1630 72%);')
        ->toContain('background: linear-gradient(270deg, #3D2143 0%, #2A1630 72%);');
});
