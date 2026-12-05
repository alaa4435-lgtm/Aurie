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

            foreach ($checksByTab[$tab] ?? [] as $check) {
                $results[] = [
                    'passed' => $this->runCheck($build, $tab, (array) $check, $source),
                    'message' => $message = $this->message((array) $check),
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
    private function runCheck(StageBuild $build, string $tab, array $check, string $source): bool
    {
        try {
            return match ([$tab, $check['type'] ?? null]) {
                ['html', 'title_not_empty'] => $this->titleNotEmpty($build, $source),
                ['html', 'element_count'] => $this->elementCount($build, $source, $check),
                ['html', 'element_text_not_empty'] => $this->elementTextNotEmpty($build, $source, $check),
                ['css', 'css_rule_sets'] => $this->cssRuleSets($source, $check),
                ['js', 'js_pattern'] => $this->jsPattern($source, $check),
                default => $this->unknownCheck($build, $tab, $check),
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
        // TODO fragment mode: parse the fragment inside a <body> wrapper, e.g. '<!DOCTYPE html><html><body>'.$html.'</body></html>'.
        // Only 'document' mode is implemented for now.
        $elements = class_exists(HTMLDocument::class)
            ? $this->queryWithHtmlDocument($html, $selector)
            : $this->queryWithDomDocument($html, $selector);

        return array_values(array_filter($elements, fn (object $element): bool => ! $this->isInsideNonContent($element)));
    }

    /**
     * PHP 8.4+: the HTML5 parser and native CSS selectors.
     *
     * @return list<object>
     */
    private function queryWithHtmlDocument(string $html, string $selector): array
    {
        $document = HTMLDocument::createFromString(
            $html === '' ? '<!DOCTYPE html>' : $html,
            LIBXML_NOERROR,
        );

        return iterator_to_array($document->querySelectorAll($selector), false);
    }

    /**
     * Older PHP: libxml's HTML parser, with Symfony CssSelector when it is available.
     *
     * @return list<object>
     */
    private function queryWithDomDocument(string $html, string $selector): array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.($html === '' ? '<html></html>' : $html));
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $expression = class_exists(CssSelectorConverter::class)
            ? (new CssSelectorConverter(false))->toXPath($selector)
            : '//'.strtolower(trim($selector));

        $nodes = (new DOMXPath($document))->query($expression);

        return $nodes === false ? [] : iterator_to_array($nodes, false);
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
     * A real rule for the selector sets the property to a non-empty value.
     * Comments never count; rules inside @media count only with allow_media.
     *
     * @param  array<string, mixed>  $check
     */
    private function cssRuleSets(string $css, array $check): bool
    {
        $document = (new CssParser($css))->parse();

        return $this->listSetsProperty(
            $document,
            $this->normalizeSelector((string) $check['selector']),
            strtolower(trim((string) $check['property'])),
            (bool) ($check['allow_media'] ?? false),
        );
    }

    private function listSetsProperty(CSSList $list, string $selector, string $property, bool $allowMedia): bool
    {
        foreach ($list->getContents() as $item) {
            if ($item instanceof DeclarationBlock && $this->blockSetsProperty($item, $selector, $property)) {
                return true;
            }

            if ($allowMedia && $item instanceof AtRuleBlockList && strtolower($item->atRuleName()) === 'media'
                && $this->listSetsProperty($item, $selector, $property, false)) {
                return true;
            }
        }

        return false;
    }

    private function blockSetsProperty(DeclarationBlock $block, string $selector, string $property): bool
    {
        $selectors = array_map(
            fn (Selector|string $item): string => $this->normalizeSelector($item instanceof Selector ? $item->getSelector() : $item),
            $block->getSelectors(),
        );

        if (! in_array($selector, $selectors, true)) {
            return false;
        }

        foreach ($block->getDeclarations() as $declaration) {
            if (strtolower(trim($declaration->getPropertyName())) !== $property) {
                continue;
            }

            $value = $declaration->getValue();
            $rendered = $value instanceof Renderable ? $value->render(OutputFormat::create()) : (string) $value;

            if (trim($rendered) !== '') {
                return true;
            }
        }

        return false;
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
