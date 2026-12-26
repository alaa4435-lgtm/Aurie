<?php

namespace App\Services;

use App\Models\StageBuild;
use App\Support\CssColor;
use App\Support\GuideText;
use Dom\HTMLDocument;
use Dom\Node;
use DOMDocument;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Sabberworm\CSS\CSSList\AtRuleBlockList;
use Sabberworm\CSS\CSSList\CSSList;
use Sabberworm\CSS\OutputFormat;
use Sabberworm\CSS\Parser as CssParser;
use Sabberworm\CSS\Property\Selector;
use Sabberworm\CSS\Renderable;
use Sabberworm\CSS\RuleSet\DeclarationBlock;
use Symfony\Component\CssSelector\CssSelectorConverter;
use Throwable;

/**
 * Checks a learner's workspace code against the checks stored in stage_builds.
 * Everything runs on the server: the browser only shows the result.
 * Learner JavaScript is never executed here; it is only read as text.
 */
class StageBuildVerifier
{
    /**
     * Elements whose content is not a real part of the page.
     * Anything inside them never counts as an element or as text.
     */
    private const NON_CONTENT_ELEMENTS = ['script', 'style', 'template', 'textarea', 'noscript'];

    /**
     * Pseudo-classes for what the visitor does (mouse, keyboard). A rule with one of them styles
     * the element only in that state, so it counts only for a check that asks for that state.
     */
    private const STATE_PSEUDO_CLASSES = ['hover', 'focus', 'focus-visible', 'focus-within', 'active', 'visited'];

    /** Text needs this contrast with its background (WCAG AA for normal text) unless a check sets its own `min`. */
    public const READABLE_CONTRAST = 4.5;

    /** Why the check that just ran failed, in words, when it can say more than its to-do text (a label, a colour pair). */
    private ?string $detail = null;

    /**
     * @param  array{html?: string|null, css?: string|null, js?: string|null}  $code
     * @return array{tabs: array<string, array{passed: bool, checks: list<array{passed: bool, message: string, html: string}>, notice: array{message: string, html: string}|null}>, all_passed: bool}
     */
    public function verify(StageBuild $build, array $code): array
    {
        $checksByTab = $build->checks ?? [];
        $tabs = [];

        foreach ($build->visibleTabs() as $tab) {
            $source = (string) ($code[$tab] ?? '');
            $results = [];

            $html = (string) ($code['html'] ?? '');

            // Code of another language in this file ("This looks like CSS"): said first, and the file waits
            $notice = $this->wrongFileNotice($build, $tab, $source);

            foreach ($checksByTab[$tab] ?? [] as $check) {
                $check = (array) $check;
                $this->detail = null;
                $passed = $this->runCheck($build, $tab, $check, $source, $html);
                $message = $this->message($check);

                // labels_match / readable_text name the label or the colours that are wrong
                if (! $passed && $this->detail !== null) {
                    $message = $this->detail.' '.$message;
                }

                // links_to names the links that are still missing
                if (! $passed && ($check['type'] ?? null) === 'links_to') {
                    $message = $this->withMissingLinks($build, $check, $html, $message);
                }

                // The right name, written with capital letters (class="LOGO"): say so
                if (! $passed) {
                    $message = $this->smallLettersHint($tab, $check, $source) ?? $message;
                }

                // The right name on the wrong attribute (class="about" where id="about" is needed): say so first
                if (! $passed && ($hint = $this->swappedAttributeHint($build, $check, $html)) !== null) {
                    $message = $hint.' '.$message;
                }

                $results[] = [
                    'passed' => $passed,
                    'message' => $message,
                    'html' => (string) GuideText::format($message),
                ];
            }

            // A visible tab with no checks is optional: it counts as passed
            $tabs[$tab] = [
                'passed' => $notice === null && collect($results)->every(fn (array $result): bool => $result['passed']),
                'checks' => $results,
                'notice' => $notice === null ? null : [
                    'message' => $notice,
                    'html' => (string) GuideText::format($notice),
                ],
            ];
        }

        return [
            'tabs' => $tabs,
            'all_passed' => collect($tabs)->every(fn (array $tab): bool => $tab['passed']),
        ];
    }

    /**
     * The messages of every failed check, in tab order.
     *
     * @param  array{tabs: array<string, array{passed: bool, checks: list<array{passed: bool, message: string, html: string}>, notice?: array{message: string, html: string}|null}>, all_passed: bool}  $result
     * @return list<string>
     */
    public function failingMessages(array $result): array
    {
        return collect($result['tabs'])
            ->flatMap(fn (array $tab) => collect($tab['checks'])
                ->reject(fn (array $check): bool => $check['passed'])
                ->pluck('message')
                ->when(isset($tab['notice']), fn ($messages) => $messages->prepend($tab['notice']['message'])))
            ->values()
            ->all();
    }

    /**
     * The checks of one file that this code does not pass, as they are stored; an all_of keeps only its failing parts.
     *
     * @param  array{html?: string|null, css?: string|null, js?: string|null}  $code
     * @return list<array<string, mixed>>
     */
    public function unmetChecks(StageBuild $build, string $tab, array $code): array
    {
        $fails = fn (array $check): bool => ! $this->runCheck($build, $tab, $check, (string) ($code[$tab] ?? ''), (string) ($code['html'] ?? ''));

        return collect($build->checks[$tab] ?? [])
            ->map(fn (mixed $check): array => (array) $check)
            ->filter($fails)
            ->map(fn (array $check): array => ($check['type'] ?? null) === 'all_of'
                ? [...$check, 'checks' => collect((array) ($check['checks'] ?? []))->map(fn (mixed $part): array => (array) $part)->filter($fails)->values()->all()]
                : $check)
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $check
     */
    private function runCheck(StageBuild $build, string $tab, array $check, string $source, string $html): bool
    {
        try {
            return match ([$tab, $check['type'] ?? null]) {
                ['html', 'title_not_empty'] => $this->titleNotEmpty($build, $source),
                ['html', 'element_count'] => $this->elementCount($build, $source, $check),
                ['html', 'element_text_not_empty'] => $this->elementTextNotEmpty($build, $source, $check),
                ['html', 'links_to'] => $this->missingHrefs($build, $source, $check) === [],
                ['html', 'labels_match'] => $this->labelsMatch($build, $source, $check),
                ['css', 'css_rule_sets'] => $this->cssRuleSets($source, $check),
                ['css', 'css_selector_matches'] => $this->cssSelectorMatches($build, $source, $html, $check),
                ['css', 'readable_text'] => $this->readableText($build, $source, $html, $check),
                ['js', 'js_pattern'] => $this->jsPattern($source, $check),
                ['js', 'js_selector_matches'] => $this->jsSelectorMatches($build, $source, $html, $check),
                default => match ($check['type'] ?? null) {
                    'all_of' => $this->allOf($build, $tab, $check, $source, $html),
                    'any_of' => $this->anyOf($build, $tab, $check, $source, $html),
                    default => $this->unknownCheck($build, $tab, $check),
                },
            };
        } catch (Throwable $exception) {
            // Broken learner code or a bad selector/pattern: the check simply fails
            Log::warning('Workspace check could not run.', [
                'stage_build_id' => $build->id,
                'tab' => $tab,
                'type' => $check['type'] ?? null,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * One to-do item made of several checks of the same file (so a file keeps at most five items):
     * it passes when every check in `checks` passes. An empty list fails closed.
     *
     * @param  array<string, mixed>  $check
     */
    private function allOf(StageBuild $build, string $tab, array $check, string $source, string $html): bool
    {
        $parts = (array) ($check['checks'] ?? []);

        return $parts !== [] && collect($parts)->every(
            fn (mixed $part): bool => $this->runCheck($build, $tab, (array) $part, $source, $html),
        );
    }

    /**
     * Several valid ways to reach the same goal: it passes when one check in `checks` passes. An empty list fails closed.
     *
     * @param  array<string, mixed>  $check
     */
    private function anyOf(StageBuild $build, string $tab, array $check, string $source, string $html): bool
    {
        return collect((array) ($check['checks'] ?? []))->contains(
            fn (mixed $part): bool => $this->runCheck($build, $tab, (array) $part, $source, $html),
        );
    }

    /**
     * The hrefs of `hrefs` that no link inside `within` points to (every one must be there).
     *
     * @param  array<string, mixed>  $check
     * @return list<string>
     */
    private function missingHrefs(StageBuild $build, string $html, array $check): array
    {
        $hrefs = (array) ($check['hrefs'] ?? []);

        if ($hrefs === []) {
            throw new \InvalidArgumentException('links_to needs hrefs.');
        }

        $document = $this->parseHtml($build, $html);
        $within = trim((string) ($check['within'] ?? ''));

        return array_values(array_filter($hrefs, fn (string $href): bool => $this->select(
            $document,
            trim($within.' a[href="'.addcslashes($href, '"\\').'"]'),
        ) === []));
    }

    /**
     * The message of a failed links_to check, followed by the links that are still missing.
     *
     * @param  array<string, mixed>  $check
     */
    private function withMissingLinks(StageBuild $build, array $check, string $html, string $message): string
    {
        try {
            $missing = $this->missingHrefs($build, $html, $check);
        } catch (Throwable) {
            return $message;
        }

        $key = app()->getLocale() === 'ar' ? 'missing_ar' : 'missing_en';
        $template = (string) ($check[$key] ?? $check['missing_en'] ?? '');

        if ($missing === [] || $template === '') {
            return $message;
        }

        $list = implode(', ', array_map(fn (string $href): string => '`'.$href.'`', $missing));

        return $message.' '.str_replace(':missing', $list, $template);
    }

    /**
     * Unknown check types fail closed.
     *
     * @param  array<string, mixed>  $check
     */
    private function unknownCheck(StageBuild $build, string $tab, array $check): bool
    {
        Log::warning('Unknown workspace check type.', [
            'stage_build_id' => $build->id,
            'tab' => $tab,
            'type' => $check['type'] ?? null,
        ]);

        return false;
    }

    /**
     * @param  array<string, mixed>  $check
     */
    private function message(array $check): string
    {
        $key = app()->getLocale() === 'ar' ? 'message_ar' : 'message_en';

        return (string) ($check[$key] ?? $check['message_en'] ?? '');
    }

    // ───────────────────────── Wrong file, capital letters ─────────────────────────

    /**
     * "This looks like CSS. It goes in style.css." when a file holds only code of another language.
     * A file that also holds its own language (HTML with a <style> inside) is left alone.
     */
    private function wrongFileNotice(StageBuild $build, string $tab, string $source): ?string
    {
        $language = $this->looksLike($tab, $source);

        if ($language === null) {
            return null;
        }

        return in_array($language, $build->visibleTabs(), true)
            ? __('workspace.wrong_file.'.$language)
            : __('workspace.wrong_file.'.$language.'_not_here');
    }

    /**
     * The language a file's code looks like, when it is not the file's own: 'html', 'css', 'js' or null.
     */
    private function looksLike(string $tab, string $source): ?string
    {
        $jsWords = '/\b(?:const|let|var)\s+[A-Za-z_$][\w$]*\s*=|\bdocument\s*\.|\bconsole\s*\.|\baddEventListener\s*\(|=>/';
        $cssRule = '/(?:^|[;}])\s*[@.#:*\[A-Za-z][^{};]*\{\s*[A-Za-z-]+\s*:/';

        if ($tab === 'html') {
            $text = preg_replace('/<!--.*?(-->|$)/s', '', $source) ?? '';

            // Any tag (<style> and <script> included) means HTML is there
            if (trim($text) === '' || preg_match('/<\s*\/?[A-Za-z!]/', $text)) {
                return null;
            }

            return match (true) {
                (bool) preg_match($jsWords, $text) => 'js',
                (bool) preg_match($cssRule, $text) => 'css',
                default => null,
            };
        }

        if ($tab === 'css') {
            $text = preg_replace('/\/\*.*?(\*\/|$)/s', '', $source) ?? '';

            return match (true) {
                (bool) preg_match('/<\s*\/?[A-Za-z][\w-]*(\s[^<>]*)?>/', $text) => 'html',
                (bool) preg_match($jsWords, $text) => 'js',
                default => null,
            };
        }

        if ($tab === 'js') {
            // Text inside quotes may hold HTML ('<p>Hi</p>'): only the code around it counts
            $text = preg_replace('/([\'"`])(?:\\.|(?!\1).)*\1/s', '""', $this->stripJsComments($source)) ?? '';

            return match (true) {
                (bool) preg_match('/<\s*\/?(?:html|head|body|div|p|h[1-6]|section|nav|ul|ol|li|a|span|header|footer|main|article|img|form|input|button|label|title|meta|link|style|script)\b[^<>]*>/i', $text) => 'html',
                ! str_contains($text, '=') && ! str_contains($text, '(') && (bool) preg_match($cssRule, $text) => 'css',
                default => null,
            };
        }

        return null;
    }

    /**
     * "Use small letters: logo" when a failed check names a class or id that the learner wrote
     * with capital letters (class="LOGO", .FEATURES, getElementById('YEAR')).
     *
     * @param  array<string, mixed>  $check
     */
    private function smallLettersHint(string $tab, array $check, string $source): ?string
    {
        $names = [];
        array_walk_recursive($check, function (mixed $value) use (&$names): void {
            if (is_string($value) && preg_match_all('/[.#]([a-z_][a-z0-9_-]*)/', $value, $found)) {
                array_push($names, ...$found[1]);
            }
        });

        if ($names === []) {
            return null;
        }

        foreach ($this->namesWritten($tab, $source) as $written) {
            $lower = strtolower($written);

            if ($written !== $lower && in_array($lower, $names, true)) {
                return __('workspace.small_letters', ['word' => $lower]);
            }
        }

        return null;
    }

    /**
     * "Use id="about" here, not class="about"." when a failed check needs an id (#about) and the
     * learner's HTML has that name only as a class, or the other way round (.logo written as id="logo").
     * A name the workspace needs both ways (section#features.features) gets no hint: both are asked for.
     *
     * @param  array<string, mixed>  $check
     */
    private function swappedAttributeHint(StageBuild $build, array $check, string $html): ?string
    {
        [$ids, $classes] = $this->namesBySign($this->checkSelectors($check));

        if ($ids === [] && $classes === []) {
            return null;
        }

        $everyCheck = collect($build->checks ?? [])->flatten(1)->flatMap(fn (mixed $part): array => $this->checkSelectors((array) $part))->all();
        [$allIds, $allClasses] = $this->namesBySign($everyCheck);

        try {
            $document = $this->parseHtml($build, $html);

            foreach (array_keys(array_diff_key($ids, $allClasses)) as $name) {
                if ($this->select($document, '[id="'.$name.'"]') === [] && $this->select($document, '[class~="'.$name.'"]') !== []) {
                    return __('workspace.use_id_not_class', ['name' => $name]);
                }
            }

            foreach (array_keys(array_diff_key($classes, $allIds)) as $name) {
                if ($this->select($document, '[class~="'.$name.'"]') === [] && $this->select($document, '[id="'.$name.'"]') !== []) {
                    return __('workspace.use_class_not_id', ['name' => $name]);
                }
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    /**
     * The id names (#about) and class names (.logo) in selectors, as two sets keyed by name.
     *
     * @param  list<string>  $selectors
     * @return array{0: array<string, true>, 1: array<string, true>}
     */
    private function namesBySign(array $selectors): array
    {
        $ids = [];
        $classes = [];

        foreach ($selectors as $selector) {
            // [href="#signup"] is an attribute value, not an id
            $selector = preg_replace('/\[[^\]]*\]/', '', $selector) ?? '';
            preg_match_all('/([.#])([\p{L}_][\p{L}\p{N}_-]*)/u', $selector, $found, PREG_SET_ORDER);

            foreach ($found as [, $sign, $name]) {
                if ($sign === '#') {
                    $ids[$name] = true;
                } else {
                    $classes[$name] = true;
                }
            }
        }

        return [$ids, $classes];
    }

    /**
     * The CSS selectors a check (and the checks inside an all_of) looks for in the page.
     *
     * @param  array<string, mixed>  $check
     * @return list<string>
     */
    private function checkSelectors(array $check): array
    {
        $selectors = [];

        foreach (['selector', 'within', 'target'] as $key) {
            foreach ((array) ($check[$key] ?? []) as $selector) {
                if (is_string($selector)) {
                    $selectors[] = $selector;
                }
            }
        }

        foreach ((array) ($check['checks'] ?? []) as $part) {
            array_push($selectors, ...$this->checkSelectors((array) $part));
        }

        return $selectors;
    }

    /**
     * The class and id names a file uses: class="…" / id="…" in HTML, .name / #name in CSS selectors,
     * the names inside quotes in JavaScript.
     *
     * @return list<string>
     */
    private function namesWritten(string $tab, string $source): array
    {
        $names = [];

        if ($tab === 'html') {
            preg_match_all('/\b(?:class|id)\s*=\s*(["\'])(.*?)\1/is', $source, $found);
            foreach ($found[2] as $value) {
                array_push($names, ...preg_split('/\s+/', trim($value), -1, PREG_SPLIT_NO_EMPTY));
            }
        } elseif ($tab === 'css') {
            // Selectors only: the { … } blocks hold values like #FFAA00
            $selectors = preg_replace('/\{[^{}]*\}/', ' ', preg_replace('/\/\*.*?(\*\/|$)/s', '', $source) ?? '') ?? '';
            preg_match_all('/[.#]([\p{L}_][\p{L}\p{N}_-]*)/u', $selectors, $found);
            $names = $found[1];
        } elseif ($tab === 'js') {
            preg_match_all('/([\'"`])([^\'"`\n]*)\1/', $source, $found);
            foreach ($found[2] as $value) {
                preg_match_all('/[\p{L}_][\p{L}\p{N}_-]*/u', $value, $words);
                array_push($names, ...$words[0]);
            }
        }

        return array_values($names);
    }

    // ───────────────────────── HTML ─────────────────────────

    private function titleNotEmpty(StageBuild $build, string $html): bool
    {
        $titles = $this->queryElements($build, $html, 'title');

        return $titles !== [] && $this->visibleText($titles[0]) !== '';
    }

    /**
     * @param  array<string, mixed>  $check
     */
    private function elementCount(StageBuild $build, string $html, array $check): bool
    {
        $count = count($this->queryElements($build, $html, (string) $check['selector']));

        if ($count < (int) ($check['min'] ?? 0)) {
            return false;
        }

        return ! isset($check['max']) || $count <= (int) $check['max'];
    }

    /**
     * Every matching element must have text; at least one must exist.
     *
     * @param  array<string, mixed>  $check
     */
    private function elementTextNotEmpty(StageBuild $build, string $html, array $check): bool
    {
        $elements = $this->queryElements($build, $html, (string) $check['selector']);

        return $elements !== []
            && collect($elements)->every(fn (object $element): bool => $this->visibleText($element) !== '');
    }

    /**
     * Real elements that match the selector. Elements inside comments are never
     * elements, and elements inside script/style/template/textarea/noscript do not count.
     *
     * @return list<object>
     */
    private function queryElements(StageBuild $build, string $html, string $selector): array
    {
        return $this->select($this->parseHtml($build, $html), $selector);
    }

    /**
     * The learner's HTML as a document. PHP 8.4+: the HTML5 parser (Dom\HTMLDocument);
     * older PHP: libxml's HTML parser (DOMDocument).
     */
    private function parseHtml(StageBuild $build, string $html): object
    {
        // Fragment mode: the learner writes one part of the page (like a <nav>), so it is parsed inside a <body>
        if ($build->mode === StageBuild::MODE_FRAGMENT) {
            $html = '<!DOCTYPE html><html><head></head><body>'.$html.'</body></html>';
        }

        if (class_exists(HTMLDocument::class)) {
            return HTMLDocument::createFromString($html === '' ? '<!DOCTYPE html>' : $html, LIBXML_NOERROR);
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.($html === '' ? '<html></html>' : $html));
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $document;
    }

    /**
     * Real elements of the document that match the selector. Elements inside comments are never
     * elements, and elements inside script/style/template/textarea/noscript do not count.
     *
     * @return list<object>
     */
    private function select(object $document, string $selector): array
    {
        if ($document instanceof HTMLDocument) {
            $elements = iterator_to_array($document->querySelectorAll($selector), false);
        } else {
            // Older PHP: Symfony CssSelector turns the selector into XPath when it is available
            $expression = class_exists(CssSelectorConverter::class)
                ? (new CssSelectorConverter(false))->toXPath($selector)
                : '//'.strtolower(trim($selector));
            $nodes = (new DOMXPath($document))->query($expression);
            $elements = $nodes === false ? [] : iterator_to_array($nodes, false);
        }

        return array_values(array_filter($elements, fn (object $element): bool => ! $this->isInsideNonContent($element)));
    }

    private function isInsideNonContent(object $element): bool
    {
        for ($node = $element->parentNode; $node !== null; $node = $node->parentNode) {
            if ($node->nodeType === XML_ELEMENT_NODE && in_array(strtolower($node->nodeName), self::NON_CONTENT_ELEMENTS, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The element's text with whitespace collapsed. Comments and the content of
     * script/style/template/textarea/noscript are left out.
     */
    private function visibleText(object $element): string
    {
        return trim(preg_replace('/\s+/u', ' ', $this->collectText($element)) ?? '');
    }

    private function collectText(object $node): string
    {
        $text = '';

        foreach ($node->childNodes as $child) {
            /** @var DOMNode|Node $child */
            if ($child->nodeType === XML_TEXT_NODE || $child->nodeType === XML_CDATA_SECTION_NODE) {
                $text .= $child->nodeValue;
            } elseif ($child->nodeType === XML_ELEMENT_NODE && ! in_array(strtolower($child->nodeName), self::NON_CONTENT_ELEMENTS, true)) {
                $text .= ' '.$this->collectText($child).' ';
            }
        }

        return $text;
    }

    // ───────────────────────── CSS ─────────────────────────

    /**
     * A real rule for one of the selectors sets one of the properties to a non-empty value
     * (or, with value, to exactly that value). selector and property may each be one string
     * or a list of accepted alternatives, so learners can write their CSS their own way.
     * Comments never count; rules inside @media count only with allow_media.
     *
     * @param  array<string, mixed>  $check
     */
    private function cssRuleSets(string $css, array $check): bool
    {
        $document = (new CssParser($css))->parse();
        $value = isset($check['value']) ? $this->normalizeValue((string) $check['value']) : null;

        return $this->listSetsProperty(
            $document,
            array_map(fn (string $selector): string => $this->normalizeSelector($selector), (array) $check['selector']),
            array_map(fn (string $property): string => strtolower(trim($property)), (array) $check['property']),
            $value,
            (bool) ($check['allow_media'] ?? false),
        );
    }

    /**
     * @param  list<string>  $selectors
     * @param  list<string>  $properties
     */
    private function listSetsProperty(CSSList $list, array $selectors, array $properties, ?string $value, bool $allowMedia): bool
    {
        foreach ($list->getContents() as $item) {
            if ($item instanceof DeclarationBlock && $this->blockSetsProperty($item, $selectors, $properties, $value)) {
                return true;
            }

            if ($allowMedia && $item instanceof AtRuleBlockList && strtolower($item->atRuleName()) === 'media'
                && $this->listSetsProperty($item, $selectors, $properties, $value, false)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $selectors
     * @param  list<string>  $properties
     */
    private function blockSetsProperty(DeclarationBlock $block, array $selectors, array $properties, ?string $value): bool
    {
        $blockSelectors = array_map(
            fn (Selector|string $item): string => $this->normalizeSelector($item instanceof Selector ? $item->getSelector() : $item),
            $block->getSelectors(),
        );

        return array_intersect($selectors, $blockSelectors) !== [] && $this->blockDeclares($block, $properties, $value);
    }

    /**
     * Semantic CSS check: a rule passes when its selector matches one of the target elements in the
     * learner's own HTML (so `.menu` on <nav class="menu"> counts for the nav), and it sets one of the
     * properties to a non-empty value (or, with value, to exactly that value).
     *
     * target and property may each be one string or a list. With state (for example "hover"), only
     * rules for that state count (`.menu a:hover`); without it, rules for a state never count.
     * Rules inside @media count only with allow_media; with media_only, ONLY rules inside @media count
     * (for example "three columns on wide screens"). With contains, the value must hold one of these words
     * (for example "auto-fit" inside a repeat()).
     *
     * @param  array<string, mixed>  $check
     */
    private function cssSelectorMatches(StageBuild $build, string $css, string $html, array $check): bool
    {
        $document = $this->parseHtml($build, $html);
        $targets = collect((array) $check['target'])
            ->flatMap(fn (string $selector): array => $this->select($document, $selector))
            ->all();

        if ($targets === []) {
            return false;
        }

        $properties = array_map(fn (string $property): string => strtolower(trim($property)), (array) $check['property']);
        $value = isset($check['value']) ? $this->normalizeValue((string) $check['value']) : null;
        $values = isset($check['values']) ? array_map(fn (string $item): string => $this->compactValue($item), (array) $check['values']) : null;
        $contains = isset($check['contains']) ? array_map(fn (string $item): string => $this->compactValue($item), (array) $check['contains']) : null;
        $colorOnly = (bool) ($check['color_only'] ?? false);
        $state = isset($check['state']) ? strtolower(trim((string) $check['state'])) : null;

        $stylesheet = (new CssParser($css))->parse();
        $variables = $colorOnly ? $this->customProperties($stylesheet) : [];
        $blocks = ($check['media_only'] ?? false)
            ? $this->mediaBlocks($stylesheet)
            : $this->declarationBlocks($stylesheet, (bool) ($check['allow_media'] ?? false));

        foreach ($blocks as $block) {
            if (! $this->blockDeclares($block, $properties, $value, $values, $colorOnly, $variables, $contains)) {
                continue;
            }

            foreach ($block->getSelectors() as $item) {
                $selector = $this->selectorForState($item instanceof Selector ? $item->getSelector() : (string) $item, $state);

                if ($selector !== null && $this->selectsAny($document, $selector, $targets)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The rules of the stylesheet, with the ones inside @media when they count.
     *
     * @return list<DeclarationBlock>
     */
    private function declarationBlocks(CSSList $list, bool $allowMedia): array
    {
        $blocks = [];

        foreach ($list->getContents() as $item) {
            if ($item instanceof DeclarationBlock) {
                $blocks[] = $item;
            } elseif ($allowMedia && $item instanceof AtRuleBlockList && strtolower($item->atRuleName()) === 'media') {
                array_push($blocks, ...$this->declarationBlocks($item, false));
            }
        }

        return $blocks;
    }

    /**
     * Only the rules inside @media blocks.
     *
     * @return list<DeclarationBlock>
     */
    private function mediaBlocks(CSSList $list): array
    {
        $blocks = [];

        foreach ($list->getContents() as $item) {
            if ($item instanceof AtRuleBlockList && strtolower($item->atRuleName()) === 'media') {
                array_push($blocks, ...$this->declarationBlocks($item, false));
            }
        }

        return $blocks;
    }

    /**
     * @param  list<string>  $properties
     * @param  list<string>|null  $values  one of these, spaces ignored (1 / -1 = 1/-1)
     * @param  bool  $colorOnly  a background must be a colour: a picture (url, gradient) does not count
     * @param  array<string, string>  $variables  the values of the stylesheet's own variables (for colorOnly)
     * @param  list<string>|null  $contains  the value holds one of these
     */
    private function blockDeclares(DeclarationBlock $block, array $properties, ?string $value, ?array $values = null, bool $colorOnly = false, array $variables = [], ?array $contains = null): bool
    {
        foreach ($block->getDeclarations() as $declaration) {
            $property = strtolower(trim($declaration->getPropertyName()));

            if (! in_array($property, $properties, true)) {
                continue;
            }

            $rendered = $this->normalizeValue($this->declarationValue($declaration));

            if ($rendered === '' || ($value !== null && $rendered !== $value)) {
                continue;
            }

            if ($values !== null && ! in_array($this->compactValue($rendered), $values, true)) {
                continue;
            }

            if ($contains !== null && ! Str::contains($this->compactValue($rendered), $contains)) {
                continue;
            }

            if ($colorOnly && str_starts_with($property, 'background') && ! $this->paintsColor($property, $this->withVariables($rendered, $variables))) {
                continue;
            }

            return true;
        }

        return false;
    }

    /**
     * The background is a colour, not a picture. A colour this cannot read (a variable from another section,
     * oklch()) counts: the browser knows it.
     */
    private function paintsColor(string $property, string $value): bool
    {
        if (CssColor::isPicture($value)) {
            return false;
        }

        return $property !== 'background' || CssColor::inShorthand($value) !== null || CssColor::isUnreadable($value);
    }

    /**
     * The variables (--sand: …) the stylesheet gives one value. A variable with several values (a theme, a
     * media query) is left out: which one applies depends on the page.
     *
     * @return array<string, string>
     */
    private function customProperties(CSSList $stylesheet): array
    {
        $values = [];

        foreach ($this->declarationBlocks($stylesheet, true) as $block) {
            foreach ($block->getDeclarations() as $declaration) {
                $name = strtolower(trim($declaration->getPropertyName()));

                if (str_starts_with($name, '--')) {
                    $values[$name][$this->normalizeValue($this->declarationValue($declaration))] = true;
                }
            }
        }

        return array_map(fn (array $found): string => (string) array_key_first($found), array_filter($values, fn (array $found): bool => count($found) === 1));
    }

    /**
     * A value with the stylesheet's own variables filled in; a variable it does not know stays as it is written.
     *
     * @param  array<string, string>  $variables
     */
    private function withVariables(string $value, array $variables): string
    {
        // A variable may hold another one; five steps also end a variable that names itself
        for ($step = 0; $step < 5 && str_contains($value, 'var('); $step++) {
            $value = preg_replace_callback(
                '/var\(\s*(--[^\s,()]+)\s*(?:,(?:[^()]|\((?:[^()]|\([^()]*\))*\))*)?\)/u',
                fn (array $match): string => $variables[$match[1]] ?? $match[0],
                $value,
            ) ?? $value;
        }

        return $value;
    }

    private function declarationValue(object $declaration): string
    {
        $declared = $declaration->getValue();

        return $declared instanceof Renderable ? $declared->render(OutputFormat::create()) : (string) $declared;
    }

    private function compactValue(string $value): string
    {
        return strtolower(preg_replace('/\s+/', '', $value) ?? '');
    }

    /**
     * The selector to look up in the HTML, without its state pseudo-classes; null when the rule does
     * not style the element itself in the asked state (another state, a ::before, nothing left).
     */
    private function selectorForState(string $selector, ?string $state): ?string
    {
        $selector = trim($selector);

        if (preg_match('/::|:(before|after|first-line|first-letter|marker|placeholder|selection)\b/i', $selector) === 1) {
            return null;
        }

        $statePattern = '/:('.implode('|', array_map(fn (string $name): string => preg_quote($name, '/'), self::STATE_PSEUDO_CLASSES)).')(?![\w-])/i';
        preg_match_all($statePattern, $selector, $matches);
        $states = array_map('strtolower', $matches[1]);

        if ($state === null ? $states !== [] : ! in_array($state, $states, true)) {
            return null;
        }

        $plain = trim((string) preg_replace($statePattern, '', $selector));

        // "a :hover" or ":hover" alone would leave nothing (or "*") to compare
        return $plain === '' || preg_match('/[\s>+~]$/', $plain) === 1 ? null : $plain;
    }

    /**
     * @param  list<object>  $targets
     */
    private function selectsAny(object $document, string $selector, array $targets): bool
    {
        try {
            $matched = $this->select($document, $selector);
        } catch (Throwable) {
            return false; // a selector the parser does not know: this rule does not count
        }

        foreach ($matched as $element) {
            foreach ($targets as $target) {
                if ($element->isSameNode($target)) {
                    return true;
                }
            }
        }

        return false;
    }

    // ───────────────────────── Labels, readable colours ─────────────────────────

    /**
     * Every <label> (inside `within`) belongs to a field: for="x" with a field id="x", or the field inside it.
     *
     * @param  array<string, mixed>  $check
     */
    private function labelsMatch(StageBuild $build, string $html, array $check): bool
    {
        $document = $this->parseHtml($build, $html);
        $fields = $this->select($document, 'input, textarea, select');

        foreach ($this->select($document, trim(($check['within'] ?? '').' label')) as $label) {
            $for = trim((string) $label->getAttribute('for'));

            if ($for === '') {
                if (collect($fields)->contains(fn (object $field): bool => $this->isInside($field, $label))) {
                    continue;
                }

                $this->detail = __('workspace.label_without_for');

                return false;
            }

            if (! collect($fields)->contains(fn (object $field): bool => $field->getAttribute('id') === $for)) {
                $this->detail = __('workspace.label_for_missing', ['for' => $for]);

                return false;
            }
        }

        return true;
    }

    private function isInside(object $node, object $ancestor): bool
    {
        for ($parent = $node->parentNode; $parent !== null; $parent = $parent->parentNode) {
            if ($parent->isSameNode($ancestor)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The text of every element the `target` selectors find is easy to read on its background: a contrast of at
     * least `min` (4.5 by default). Colours come from the learner's CSS the way the browser applies them
     * (specificity, order, inherited text colour, the nearest background). Text on a picture (url, gradient)
     * or on a colour this cannot read (a variable from another section, currentColor) always passes: there is
     * nothing to measure.
     *
     * @param  array<string, mixed>  $check
     */
    private function readableText(StageBuild $build, string $css, string $html, array $check): bool
    {
        $document = $this->parseHtml($build, $html);
        $rules = $this->cascadeRules($document, $css);
        $minimum = (float) ($check['min'] ?? self::READABLE_CONTRAST);

        foreach ((array) $check['target'] as $target) {
            foreach ($this->select($document, $target) as $element) {
                if ($this->visibleText($element) === '') {
                    continue;
                }

                $text = $this->textColor($element, $rules);
                $background = $this->backgroundColor($element, $rules);

                if ($text === null || $background === null || $background === 'picture') {
                    continue;
                }

                if (CssColor::contrast($text['color'], $background['color']) < $minimum) {
                    $this->detail = __('workspace.hard_to_read', ['selector' => $target, 'text' => $text['written'], 'background' => $background['written']]);

                    return false;
                }
            }
        }

        return true;
    }

    /**
     * The learner's top-level rules, each with the elements it styles (states like :hover left out),
     * its specificity and its place in the file.
     *
     * @return list<array{elements: list<object>, rank: array{0: int, 1: int}, declarations: list<array{0: string, 1: string, 2: bool}>}>
     */
    private function cascadeRules(object $document, string $css): array
    {
        $rules = [];
        $order = 0;
        $stylesheet = (new CssParser($css))->parse();
        $variables = $this->customProperties($stylesheet);

        foreach ($this->declarationBlocks($stylesheet, false) as $block) {
            $declarations = array_map(
                fn (object $declaration): array => [strtolower(trim($declaration->getPropertyName())), $this->withVariables($this->normalizeValue($this->declarationValue($declaration)), $variables), $declaration->getIsImportant()],
                $block->getDeclarations(),
            );

            foreach ($block->getSelectors() as $item) {
                $selector = $this->selectorForState($item instanceof Selector ? $item->getSelector() : (string) $item, null);

                if ($selector === null) {
                    continue;
                }

                try {
                    $elements = $this->select($document, $selector);
                } catch (Throwable) {
                    continue;
                }

                $rules[] = ['elements' => $elements, 'rank' => [$this->specificity($selector), $order++], 'declarations' => $declarations];
            }
        }

        return $rules;
    }

    /**
     * The declarations of the given properties that apply to one element, in the order the browser applies them
     * (specificity, then order in the file, then !important last).
     *
     * @param  list<array{elements: list<object>, rank: array{0: int, 1: int}, declarations: list<array{0: string, 1: string, 2: bool}>}>  $rules
     * @param  list<string>  $properties
     * @return list<array{0: string, 1: string, 2: bool}>
     */
    private function declarationsFor(object $element, array $rules, array $properties): array
    {
        $applying = array_values(array_filter($rules, fn (array $rule): bool => collect($rule['elements'])->contains(fn (object $node): bool => $node->isSameNode($element))));
        usort($applying, fn (array $a, array $b): int => $a['rank'] <=> $b['rank']);

        return collect($applying)
            ->flatMap(fn (array $rule): array => array_values(array_filter($rule['declarations'], fn (array $declaration): bool => in_array($declaration[0], $properties, true))))
            ->sortBy(fn (array $declaration, int $position): array => [$declaration[2] ? 1 : 0, $position])
            ->values()
            ->all();
    }

    /**
     * The text colour of an element: its own, else inherited; links and buttons start with the browser's own.
     *
     * @return array{color: array{0: float, 1: float, 2: float, 3: float}, written: string}|null
     */
    private function textColor(object $element, array $rules): ?array
    {
        for ($node = $element; $node !== null && $node->nodeType === XML_ELEMENT_NODE; $node = $node->parentNode) {
            $declared = $this->declarationsFor($node, $rules, ['color']);

            if ($declared !== []) {
                $written = end($declared)[1];
                $color = CssColor::parse($written);

                return $color === null ? null : ['color' => $color, 'written' => $written];
            }

            $tag = strtolower($node->nodeName);

            if ($tag === 'a') {
                return ['color' => [0.0, 0.0, 238.0, 1.0], 'written' => 'blue'];
            }

            if (in_array($tag, ['button', 'input', 'select', 'textarea'], true)) {
                return ['color' => [0.0, 0.0, 0.0, 1.0], 'written' => 'black'];
            }
        }

        return ['color' => [0.0, 0.0, 0.0, 1.0], 'written' => 'black'];
    }

    /**
     * The background behind an element: the nearest colour or picture on it or its parents ('picture' for an
     * image or a gradient, null for a colour this cannot read); white when none is set.
     *
     * @return array{color: array{0: float, 1: float, 2: float, 3: float}, written: string}|'picture'|null
     */
    private function backgroundColor(object $element, array $rules): array|string|null
    {
        for ($node = $element; $node !== null && $node->nodeType === XML_ELEMENT_NODE; $node = $node->parentNode) {
            $picture = false;
            $written = null;
            $shorthand = false;

            foreach ($this->declarationsFor($node, $rules, ['background', 'background-color', 'background-image']) as [$property, $value]) {
                if ($property === 'background') {
                    $picture = CssColor::isPicture($value);
                    $written = CssColor::inShorthand($value) === null && ! CssColor::isUnreadable($value) ? null : $value;
                    $shorthand = true;
                } elseif ($property === 'background-color') {
                    $written = $value;
                    $shorthand = false;
                } else {
                    $picture = CssColor::isPicture($value);
                }
            }

            if ($picture) {
                return 'picture';
            }

            if ($written !== null) {
                $color = $shorthand ? CssColor::inShorthand($written) : CssColor::parse($written);

                if ($color === null) {
                    return null;
                }

                if ($color[3] > 0) {
                    return ['color' => $color, 'written' => $this->colorWord($written)];
                }
            } elseif (in_array(strtolower($node->nodeName), ['button', 'select'], true)) {
                return ['color' => [239.0, 239.0, 239.0, 1.0], 'written' => 'lightgray'];
            }
        }

        return ['color' => [255.0, 255.0, 255.0, 1.0], 'written' => 'white'];
    }

    /** The colour word inside a background value ("teal" in "teal no-repeat"). */
    private function colorWord(string $value): string
    {
        preg_match_all('/[a-z-]+\([^)]*\)|[^\s,]+/i', $value, $tokens);

        return collect($tokens[0])->first(fn (string $token): bool => CssColor::parse($token) !== null) ?? $value;
    }

    /** A selector's specificity as one number: ids, then classes / attributes / pseudo-classes, then tags. */
    private function specificity(string $selector): int
    {
        $plain = preg_replace('/\[[^\]]*\]/', '.attr', $selector) ?? $selector;
        // Names may be Arabic (.بطاقة): letters of any language count, not only A-Z
        $ids = preg_match_all('/#[\p{L}\p{N}_-]+/u', $plain);
        $classes = preg_match_all('/\.[\p{L}\p{N}_-]+|:(?!:)[\w-]+/u', $plain);
        $tags = preg_match_all('/(?:^|[\s>+~(])([a-z][\w-]*)/iu', $plain);

        return $ids * 10000 + $classes * 100 + $tags;
    }

    private function normalizeValue(string $value): string
    {
        return strtolower(preg_replace('/\s+/', ' ', trim($value)) ?? '');
    }

    private function normalizeSelector(string $selector): string
    {
        return strtolower(preg_replace('/\s+/', ' ', trim($selector)) ?? '');
    }

    // ───────────────────────── JavaScript ─────────────────────────

    /**
     * The pattern (from the database only) must match the code with its comments removed.
     *
     * @param  array<string, mixed>  $check
     */
    private function jsPattern(string $js, array $check): bool
    {
        $flags = preg_replace('/[^imsux]/', '', (string) ($check['flags'] ?? '')) ?? '';
        $regex = '~'.str_replace('~', '\~', (string) $check['pattern']).'~'.$flags;
        $matched = @preg_match($regex, $this->stripJsComments($js));

        if ($matched === false) {
            throw new \RuntimeException('Invalid js_pattern: '.preg_last_error_msg());
        }

        return $matched === 1;
    }

    /**
     * Semantic JavaScript check: the code looks an element up (querySelector, querySelectorAll,
     * getElementById, getElementsByTagName or getElementsByClassName) with a selector that matches
     * one of the target elements in the learner's own HTML. So `document.querySelector('.title')`
     * counts for the h1 when the h1 has class="title". The JavaScript is only read as text, never run:
     * the argument must be a plain string ('…', "…" or `…` without ${}), and calls inside comments do not count.
     *
     * @param  array<string, mixed>  $check
     */
    private function jsSelectorMatches(StageBuild $build, string $js, string $html, array $check): bool
    {
        $document = $this->parseHtml($build, $html);
        $targets = collect((array) $check['target'])
            ->flatMap(fn (string $selector): array => $this->select($document, $selector))
            ->all();

        if ($targets === []) {
            return false;
        }

        foreach ($this->jsLookups($this->stripJsComments($js)) as $selector) {
            if ($this->selectsAny($document, $selector, $targets)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Every element lookup in the code, as a CSS selector.
     *
     * @return list<string>
     */
    private function jsLookups(string $js): array
    {
        preg_match_all(
            '/\b(querySelectorAll|querySelector|getElementById|getElementsByTagName|getElementsByClassName)\s*\(\s*([\'"`])((?:\\\\.|(?!\2)[^\\\\])*)\2\s*\)/',
            $js,
            $calls,
            PREG_SET_ORDER,
        );

        $selectors = [];

        foreach ($calls as [, $method, $quote, $argument]) {
            if ($quote === '`' && str_contains($argument, '${')) {
                continue; // built at run time: we cannot know the selector without running the code
            }

            $selector = $this->lookupSelector($method, stripcslashes($argument));

            if ($selector !== null) {
                $selectors[] = $selector;
            }
        }

        return $selectors;
    }

    /**
     * The CSS selector a lookup method uses; null when the argument cannot be one.
     */
    private function lookupSelector(string $method, string $argument): ?string
    {
        $argument = trim($argument);
        $quoted = fn (string $value): string => '"'.addcslashes($value, '"\\').'"';

        return match ($method) {
            'querySelector', 'querySelectorAll' => $argument === '' ? null : $argument,
            'getElementById' => $argument === '' ? null : '[id='.$quoted($argument).']',
            'getElementsByTagName' => preg_match('/^(\*|[a-z][a-z0-9-]*)$/i', $argument) === 1 ? $argument : null,
            'getElementsByClassName' => $argument === '' ? null : implode('', array_map(
                fn (string $class): string => '[class~='.$quoted($class).']',
                preg_split('/\s+/', $argument) ?: [],
            )),
            default => null,
        };
    }

    /**
     * Remove // and block comments while leaving '…', "…" and `…` strings untouched,
     * so "http://x" inside a string is not taken for a comment.
     */
    public function stripJsComments(string $js): string
    {
        $output = '';
        $length = strlen($js);
        $quote = null;

        for ($i = 0; $i < $length; $i++) {
            $char = $js[$i];
            $next = $js[$i + 1] ?? '';

            if ($quote !== null) {
                $output .= $char;

                if ($char === '\\' && $i + 1 < $length) {
                    $output .= $next;
                    $i++;
                } elseif ($char === $quote) {
                    $quote = null;
                }

                continue;
            }

            if ($char === '"' || $char === "'" || $char === '`') {
                $quote = $char;
                $output .= $char;
            } elseif ($char === '/' && $next === '/') {
                $end = strpos($js, "\n", $i);
                $i = ($end === false ? $length : $end) - 1;
            } elseif ($char === '/' && $next === '*') {
                $end = strpos($js, '*/', $i + 2);
                $i = $end === false ? $length : $end + 1;
                $output .= ' ';
            } else {
                $output .= $char;
            }
        }

        return $output;
    }
}
