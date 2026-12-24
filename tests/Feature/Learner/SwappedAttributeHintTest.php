<?php

use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\Template;
use App\Services\StageBuildVerifier;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

beforeEach(function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageBuildSeeder::class]);
});

function seededBuild(string $template, string $slug): StageBuild
{
    return Stage::query()
        ->where('template_id', Template::where('slug', $template)->value('id'))
        ->where('slug', $slug)
        ->firstOrFail()
        ->buildSpec;
}

/**
 * @param  array{html?: string, css?: string, js?: string}  $code
 * @return list<array{passed: bool, message: string, html: string}>
 */
function checksOf(StageBuild $build, array $code, string $tab = 'html'): array
{
    return app(StageBuildVerifier::class)->verify($build, $code)['tabs'][$tab]['checks'];
}

it('says to use id instead of class on every red item of the about section', function () {
    $html = '<section class="about"><h2>About me</h2><p>I like cats.</p>'
        .'<ul class="skills"><li>HTML</li><li>CSS</li><li>Drawing</li></ul></section>';

    $failed = collect(checksOf(seededBuild('portfolio', 'about-build'), ['html' => $html, 'css' => '']))
        ->reject(fn (array $check): bool => $check['passed']);

    $hint = __('workspace.use_id_not_class', ['name' => 'about']);

    expect($failed)->not->toBeEmpty()
        ->and($failed->every(fn (array $check): bool => str_starts_with($check['message'], $hint.' ')))->toBeTrue()
        ->and($hint)->toBe('Use `id="about"` here, not `class="about"`.');
});

it('says to use class instead of id where the check needs a class', function () {
    $html = '<nav><span id="logo">Lulu</span><ul><li><a href="#about">About</a></li>'
        .'<li><a href="#projects">Projects</a></li><li><a href="#contact">Contact</a></li></ul></nav>';

    $messages = collect(checksOf(seededBuild('portfolio', 'navbar-build'), ['html' => $html, 'css' => '']))
        ->reject(fn (array $check): bool => $check['passed'])
        ->pluck('message');

    expect($messages)->not->toBeEmpty()
        ->and($messages->first())->toStartWith(__('workspace.use_class_not_id', ['name' => 'logo']));
});

it('gives the hint for the year span of the footer', function () {
    $html = '<footer><a href="https://example.com" target="_blank">One</a><a href="https://example.org" target="_blank">Two</a>'
        .'<p>&copy; <span class="year"></span> Lulu</p></footer>';

    $year = collect(checksOf(seededBuild('portfolio', 'footer-build'), ['html' => $html]))
        ->first(fn (array $check): bool => ! $check['passed']);

    expect($year['message'])->toStartWith(__('workspace.use_id_not_class', ['name' => 'year']));
});

it('gives no hint when a check needs the name as both id and class', function () {
    $html = '<section class="features"><h2>Features</h2>'
        .str_repeat('<div class="feature"><h3>One</h3><p>Text.</p></div>', 3).'</section>';

    $messages = collect(checksOf(seededBuild('landing-page', 'features-build'), ['html' => $html, 'css' => '']))
        ->reject(fn (array $check): bool => $check['passed'])
        ->pluck('message');

    expect($messages)->not->toBeEmpty()
        ->and($messages->contains(fn (string $message): bool => str_contains($message, 'here, not')))->toBeFalse();
});

it('gives no hint for a link to an id, or when the name is simply missing', function () {
    $html = '<section id="about"><h2>About me</h2><p>I like cats.</p><ul class="skill"><li>HTML</li></ul></section>';

    $messages = collect(checksOf(seededBuild('portfolio', 'about-build'), ['html' => $html, 'css' => '']))
        ->reject(fn (array $check): bool => $check['passed'])
        ->pluck('message');

    expect($messages)->not->toBeEmpty()
        ->and($messages->contains(fn (string $message): bool => str_contains($message, 'here, not')))->toBeFalse();
});

it('writes the hint in Arabic', function () {
    app()->setLocale('ar');

    $html = '<section class="about"><h2>عني</h2><p>أحب القطط.</p><ul class="skills"><li>HTML</li><li>CSS</li><li>رسم</li></ul></section>';

    $failed = collect(checksOf(seededBuild('portfolio', 'about-build'), ['html' => $html, 'css' => '']))
        ->first(fn (array $check): bool => ! $check['passed']);

    expect($failed['message'])->toStartWith(__('workspace.use_id_not_class', ['name' => 'about'], 'ar'))
        ->and($failed['html'])->toContain('<code');
});
