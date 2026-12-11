<?php

namespace App\Services;

use App\Models\StageBuild;
use App\Support\GuideText;
use Dom\HTMLDocument;
use Dom\Node;
use DOMDocument;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Facades\Log;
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

    /**
     * @param  array{html?: string|null, css?: string|null, js?: string|null}  $code
     * @return array{tabs: array<string, array{passed: bool, checks: list<array{passed: bool, message: string, html: string}>}>, all_passed: bool}
     */
    public function verify(StageBuild $build, array $code): array
    {
        $checksByTab = $build->checks ?? [];
        $tabs = [];

        foreach ($build->visibleTabs() as $tab) {
            $source = (string) ($code[$tab] ?? '');
            $results = [];

            $html = (string) ($code['html'] ?? '');

            foreach ($checksByTab[$tab] ?? [] as $check) {
                $check = (array) $check;
                $passed = $this->runCheck($build, $tab, $check, $source, $html);
                $message = $this->message($check);

                // links_to names the links that are still missing
                if (! $passed && ($check['type'] ?? null) === 'links_to') {
                    $message = $this->withMissingLinks($build, $check, $html, $message);
                }

                $results[] = [
                    'passed' => $passed,
                    'message' => $message,
                    'html' => (string) GuideText::format($message),
                ];
            }

            // A visible tab with no checks is optional: it counts as passed
            $tabs[$tab] = [
                'passed' => collect($results)->every(fn (array $result): bool => $result['passed']),
                'checks' => $results,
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
     * @param  array{tabs: array<string, array{passed: bool, checks: list<array{passed: bool, message: string, html: string}>}>, all_passed: bool}  $result
     * @return list<string>
     */
    public function failingMessages(array $result): array
    {
        return collect($result['tabs'])
            ->flatMap(fn (array $tab) => $tab['checks'])
            ->reject(fn (array $check): bool => $check['passed'])
            ->pluck('message')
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
                ['css', 'css_rule_sets'] => $this->cssRuleSets($source, $check),
                ['css', 'css_selector_matches'] => $this->cssSelectorMatches($build, $source, $html, $check),
                ['js', 'js_pattern'] => $this->jsPattern($source, $check),
                ['js', 'js_selector_matches'] => $this->jsSelectorMatches($build, $source, $html, $check),
                default => ($check['type'] ?? null) === 'all_of'
                    ? $this->allOf($build, $tab, $check, $source, $html)
                    : $this->unknownCheck($build, $tab, $check),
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
     * Rules inside @media count only with allow_media.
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
        $state = isset($check['state']) ? strtolower(trim((string) $check['state'])) : null;

        foreach ($this->declarationBlocks((new CssParser($css))->parse(), (bool) ($check['allow_media'] ?? false)) as $block) {
            if (! $this->blockDeclares($block, $properties, $value)) {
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
     * @param  list<string>  $properties
     */
    private function blockDeclares(DeclarationBlock $block, array $properties, ?string $value): bool
    {
        foreach ($block->getDeclarations() as $declaration) {
            if (! in_array(strtolower(trim($declaration->getPropertyName())), $properties, true)) {
                continue;
            }

            $declared = $declaration->getValue();
            $rendered = $this->normalizeValue($declared instanceof Renderable ? $declared->render(OutputFormat::create()) : (string) $declared);

            if ($rendered !== '' && ($value === null || $rendered === $value)) {
                return true;
            }
        }

        return false;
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
