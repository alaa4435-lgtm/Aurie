<?php

namespace App\Support;

use App\Models\StageGuide;
use Illuminate\Support\Str;

/**
 * What each "Your turn" challenge asks for, so Run says "Done" only when the learner did that
 * (the property and value it names, their own words, one more element), not after any change.
 *
 * Found by "<template>/<guide stage slug>/<lesson key>" (template "shared" for Stage 0; lesson key as in
 * GuideLessonTexts::key()). The checks run in the browser on the learner's code
 * (resources/views/learner/stage-guide/partials/script.blade.php); a lesson without a goal here keeps
 * "any change counts". Goal types:
 *   css         selector + property: one of `values`, or (no values) a value other than the lesson's own
 *   css_absent  selector + property: no longer set
 *   text        selector: their own words in the matching elements (all, or `mode` any), optionally one of `values`
 *               and without `lacks`
 *   count       selector: at least `min` elements
 *   attr        selector + attribute: one of `values`, or matching `pattern` and changed
 *   code        the code matches `pattern` (e.g. a JavaScript line); `lacks` = text that must be gone
 */
final class GuideTryGoals
{
    private const LINK = '^https?://[^\s/]+\.[^\s]+';

    /**
     * The goal of one lesson's challenge, each part with its "Not yet" message in the current language.
     *
     * @param  array<string, mixed>  $lesson
     * @return list<array<string, mixed>>|null
     */
    public static function for(StageGuide $guide, array $lesson): ?array
    {
        $template = $guide->stage?->template?->slug ?? 'shared';
        $parts = self::all()[$template.'/'.$guide->stage?->slug.'/'.GuideLessonTexts::key($lesson)] ?? null;

        if ($parts === null) {
            return null;
        }

        $task = (string) (StageGuide::lessonText($lesson, 'try') ?? '');

        return array_map(fn (array $part): array => [...$part, 'message' => self::message($part, $task)], $parts);
    }

    /**
     * The goal in words, for the stage editor: the "Not yet: …" message learners get, without "Not yet". A code pattern has no message of its
     * own (theirs repeats the text of the task, which the admin can edit), so the pattern itself is put into words.
     *
     * @param  array<string, mixed>  $lesson
     * @return list<string>
     */
    public static function describe(StageGuide $guide, array $lesson): array
    {
        return array_map(fn (array $part): string => $part['type'] === 'code'
            ? str_replace('`', '', WorkspaceChecks::describe(['type' => 'js_pattern', 'pattern' => $part['pattern']])[0])
            : Str::ucfirst(Str::after($part['message'], ': ')), self::for($guide, $lesson) ?? []);
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public static function all(): array
    {
        $css = fn (string $selector, string $property, ?array $values = null): array => ['type' => 'css', 'selector' => $selector, 'property' => $property, 'values' => $values];
        $text = fn (string $selector, array $extra = []): array => ['type' => 'text', 'selector' => $selector, ...$extra];
        $code = fn (string $pattern, ?string $lacks = null): array => ['type' => 'code', 'pattern' => $pattern, 'lacks' => $lacks];
        $year = [$code("year\\.textContent\\s*=\\s*(['\"`])Next year\\1")];

        return [
            // Stage 0
            'shared/intro-web-dev-guide/the-skeleton-of-a-web-page' => [$text('title'), $text('h1')],
            'shared/intro-web-dev-guide/your-first-heading' => [$text('h1')],
            'shared/intro-web-dev-guide/the-language-of-your-site' => [['type' => 'attr', 'selector' => 'html', 'attribute' => 'dir', 'values' => ['ltr']]],
            'shared/intro-web-dev-guide/paragraphs' => [['type' => 'count', 'selector' => 'p', 'min' => 3]],
            'shared/intro-web-dev-guide/links-and-attributes' => [['type' => 'attr', 'selector' => 'a', 'attribute' => 'href', 'pattern' => self::LINK], $text('a')],
            'shared/intro-web-dev-guide/your-first-style-with-css' => [$css('h1', 'color', ['red', 'blue'])],
            'shared/intro-web-dev-guide/making-the-page-react-with-javascript' => [$code("textContent\\s*=\\s*(['\"`])(?!\\1)[^\\n]*?\\S[^\\n]*?\\1", 'You clicked!')],
            'shared/intro-web-dev-guide/an-icon-for-your-tab' => [['type' => 'attr', 'selector' => 'link[rel="icon"]', 'attribute' => 'href', 'values' => ['star.png', 'heart.png']]],

            // Portfolio
            'portfolio/navbar-guide/the-menu-in-html' => [$text('.logo')],
            'portfolio/navbar-guide/one-row-with-flexbox' => [$css('nav', 'justify-content', ['center'])],
            'portfolio/navbar-guide/color-and-space' => [$css('nav', 'background-color', ['navy', 'teal'])],
            'portfolio/navbar-guide/react-to-the-mouse' => [$css('nav a:hover', 'color')],
            'portfolio/hero-guide/name-sentence-button' => [$text('.hero h1'), $text('.hero p')],
            'portfolio/hero-guide/center-and-size' => [$css('.hero h1', 'font-size', ['64px'])],
            'portfolio/hero-guide/a-color-or-a-picture-behind' => [['type' => 'css_absent', 'selector' => '.hero', 'property' => 'background-image'], $css('.hero', 'background-color', ['peachpuff'])],
            'portfolio/hero-guide/make-a-button' => [$css('.btn', 'background-color', ['teal', 'crimson'])],
            'portfolio/about-guide/a-few-words-about-you' => [$text('#about p'), ['type' => 'count', 'selector' => '.skills li', 'min' => 4]],
            'portfolio/about-guide/a-row-of-skills' => [$css('.skills', 'gap', ['24px'])],
            'portfolio/about-guide/skills-as-tags' => [$css('.skills li', 'border-radius', ['4px'])],
            'portfolio/about-guide/your-photo-beside-the-words' => [$css('.intro img', 'width', ['160px']), $css('.intro img', 'height', ['160px'])],
            'portfolio/projects-guide/one-card-per-project' => [$text('.card h3', ['mode' => 'any']), $text('.card p', ['mode' => 'any'])],
            'portfolio/projects-guide/a-grid-that-fits-any-screen' => [$code('minmax\\(\\s*300px')],
            'portfolio/projects-guide/cards-you-want-to-click' => [$css('.card:hover', 'border-top-color', ['teal', 'orange'])],
            'portfolio/projects-guide/photos-in-your-cards' => [$css('.card img', 'height', ['220px'])],
            'portfolio/contact-guide/three-fields-and-a-button' => [$text('button', ['values' => ['Send message']])],
            'portfolio/contact-guide/a-tidy-form' => [$css('form', 'max-width', ['220px'])],
            'portfolio/contact-guide/where-am-i-typing' => [$css('input:focus', 'outline-width', ['3px'])],
            'portfolio/footer-guide/your-profiles' => [['type' => 'attr', 'selector' => 'footer a', 'attribute' => 'href', 'pattern' => self::LINK]],
            'portfolio/footer-guide/a-dark-ending' => [$css('footer a', 'color', ['white'])],
            'portfolio/footer-guide/this-year-every-year' => $year,

            // Landing page
            'landing-page/header-guide/name-link-button' => [$text('.brand')],
            'landing-page/header-guide/one-row' => [$css('nav', 'gap', ['40px'])],
            'landing-page/header-guide/the-button-that-stands-out' => [$css('.button', 'background-color', ['teal', 'crimson'])],
            'landing-page/header-guide/stay-on-top' => [$css('.site-header', 'top', ['20px'])],
            'landing-page/hero-guide/benefit-detail-button' => [$text('.hero h1')],
            'landing-page/hero-guide/a-calm-background' => [$css('.hero', 'background-color', ['peachpuff'])],
            'landing-page/hero-guide/short-lines' => [$css('.hero p', 'max-width', ['160px'])],
            'landing-page/hero-guide/a-picture-beside-the-words' => [$css('.hero', 'gap', ['48px'])],
            'landing-page/features-guide/three-reasons' => [$text('.feature h3')],
            'landing-page/features-guide/side-by-side' => [$css('.features', 'grid-template-columns', ['repeat(2, 1fr)'])],
            'landing-page/features-guide/look-like-cards' => [$css('.feature', 'border-radius', ['0'])],
            'landing-page/features-guide/phones-get-one-column' => [$code('min-width\\s*:\\s*2000px')],
            'landing-page/features-guide/a-picture-on-each-card' => [$css('.feature img', 'height', ['160px'])],
            'landing-page/cta-guide/ask-for-one-thing' => [$text('button')],
            'landing-page/cta-guide/a-dark-box' => [$css('.cta', 'background-color', ['indigo'])],
            'landing-page/cta-guide/ready-to-press' => [$css('.cta button:hover', 'background-color')],
            'landing-page/cta-guide/a-picture-beside-the-form' => [$css('.signup-row img', 'width', ['260px'])],
            'landing-page/footer-guide/the-last-links' => [$text('footer p', ['lacks' => 'Bloom'])],
            'landing-page/footer-guide/a-row-that-wraps' => [$css('.site-footer', 'gap', ['48px'])],
            'landing-page/footer-guide/this-year-every-year' => $year,
        ];
    }

    /**
     * A selector as the learner reads it: a bare tag name (h1) as <h1>, anything else as written.
     */
    private static function label(string $selector): string
    {
        return preg_match('/^[a-z][a-z0-9]*$/', $selector) ? '<'.$selector.'>' : $selector;
    }

    /**
     * "Not yet: …" for one part of a goal; a code pattern repeats the task itself.
     *
     * @param  array<string, mixed>  $part
     */
    private static function message(array $part, string $task): string
    {
        $values = collect($part['values'] ?? [])->implode(' '.__('stages.try_goal.or').' ');
        $selector = self::label((string) ($part['selector'] ?? ''));

        return match ($part['type']) {
            'css' => $values !== ''
                ? __('stages.try_goal.css_value', ['selector' => $part['selector'], 'property' => $part['property'], 'values' => $values])
                : __('stages.try_goal.css_new', ['selector' => $part['selector'], 'property' => $part['property']]),
            'css_absent' => __('stages.try_goal.css_absent', ['selector' => $part['selector'], 'property' => $part['property']]),
            'text' => $values !== ''
                ? __('stages.try_goal.text_value', ['selector' => $selector, 'values' => $values])
                : __('stages.try_goal.text', ['selector' => $selector]),
            'count' => __('stages.try_goal.count', ['selector' => $selector, 'min' => $part['min']]),
            'attr' => isset($part['values'])
                ? __('stages.try_goal.attr_value', ['attribute' => $part['attribute'], 'values' => $values])
                : __('stages.try_goal.attr_link', ['attribute' => $part['attribute']]),
            default => __('stages.try_goal.task', ['task' => $task]),
        };
    }
}
