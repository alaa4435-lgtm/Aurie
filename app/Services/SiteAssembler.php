<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\StageProgress;
use App\Support\LogoFont;
use App\Support\PictureRewriter;
use App\Support\PracticeForm;
use App\Support\SiteLanguage;
use Dom\HTMLDocument;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Joins the parts of a project into one page. This is the only joining rule: the finished website uses it
 * for every part, the workspace preview for the current part alone (marks show where the code being typed
 * goes; public/js/workspace/preview.js only fills them in).
 *
 * The HTML, the CSS and the JavaScript of the parts each follow the stage order. Every part keeps its
 * own <style> and <script>, so a missing } or an error in one part does not stop the next one.
 *
 * The result holds learner code: only show it in an iframe with sandbox="allow-scripts"
 * (never allow-same-origin), or with the headers of SiteController.
 */
class SiteAssembler
{
    /** Where preview.js puts the code being typed. */
    public const LIVE_PART = [
        'html' => '<!--aurie:html-->',
        'css' => '/*aurie:css*/',
        'js' => '/*aurie:js*/',
    ];

    /**
     * The starter's page rule lives in the first part's CSS. The preview of a later part starts from it, so the part
     * has the same font and edges as on the finished website.
     */
    private const PAGE_RULE = ['html' => '', 'css' => 'body { margin: 0; font-family: system-ui, "Segoe UI", Arial, sans-serif; }', 'js' => ''];

    /**
     * Only for pages shown in an <iframe srcdoc>: there, "#contact" means "#contact of the Aurie page", so a
     * click would load Aurie inside the frame. This keeps the jump inside the learner's page.
     */
    private const FRAME_LINKS = '<script>document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest(\'a[href^="#"]\');if(a&&!e.defaultPrevented){e.preventDefault();location.hash=a.getAttribute("href");}});</script>';

    private const LINKED_FILES = [
        '/<link\b[^>]*\bhref\s*=\s*["\']?(?:\.\/)?style\.css["\']?[^>]*>/i',
        '/<script\b[^>]*\bsrc\s*=\s*["\']?(?:\.\/)?script\.js["\']?[^>]*>\s*<\/script\s*>/i',
    ];

    public function __construct(private ProjectProgressService $progress, private PictureService $pictures) {}

    /**
     * The whole website: every part with saved code.
     */
    public function site(Project $project): string
    {
        $steps = $this->stepsWithBuild($project);

        return $this->withPictures($this->join($this->savedCode($this->onSite($steps))->all(), $project->title, $this->languageFrom($steps, $project)), $project);
    }

    /**
     * Parts that never take pictures: no picture button, panel or drop in their workspace.
     */
    public const PARTS_WITHOUT_PICTURES = ['navbar', 'header', 'footer'];

    /**
     * The brand name in the Aurie logo font (LogoFont), at the end of <head>. Every joined page already has it (the
     * preview and the site alike); this adds it to a page saved before that (an older deployment).
     */
    public function withLogoFont(string $page): string
    {
        if (str_contains($page, LogoFont::MARKER)) {
            return $page;
        }

        return str_contains($page, '</head>') ? Str::replaceFirst('</head>', LogoFont::style().'</head>', $page) : LogoFont::style().$page;
    }

    /**
     * A send button that answers (PracticeForm). Added when a page is shown, never saved in it, so websites that
     * were published earlier get it too.
     */
    public function withPracticeForms(string $page): string
    {
        return Str::replaceFirst('<head>', '<head>'.PracticeForm::script(), $page);
    }

    /**
     * The page without the logo font Aurie adds: only what comes from the learner, to compare two versions.
     */
    public function withoutLogoFont(string $page): string
    {
        return (string) preg_replace('/<style '.preg_quote(LogoFont::MARKER, '/').'>.*?<\/style>\n?/s', '', $page);
    }

    /**
     * Bare picture names (url("sunset.jpg"), src="sunset.jpg") become the addresses of the project owner's
     * pictures or of the starter pictures. Other names stay as they are.
     */
    public function withPictures(string $page, Project $project): string
    {
        return PictureRewriter::rewrite($page, $this->pictures->mapFor($project->user));
    }

    /**
     * The page of the workspace preview: only this stage, as marks for its live code (the other parts are on the
     * finished website). Null when the stage is a page of its own (Stage 0).
     */
    public function previewPage(Project $project, Stage $stage): ?string
    {
        $build = $stage->buildSpec;

        if ($build === null || ! $build->include_in_site || $build->mode !== StageBuild::MODE_FRAGMENT) {
            return null;
        }

        $steps = $this->stepsWithBuild($project);
        $isFirst = $this->onSite($steps)->first()?->stage_id === $stage->id;
        $parts = $isFirst ? [self::LIVE_PART] : [self::PAGE_RULE, self::LIVE_PART];

        return $this->withPictures($this->forFrame($this->join($parts, $project->title, $this->languageFrom($steps, $project))), $project);
    }

    /**
     * The saved code of every part of the website, in stage order. A part without saved code is left out.
     *
     * @return Collection<int, array{html: string, css: string, js: string}>
     */
    public function parts(Project $project): Collection
    {
        return $this->savedCode($this->siteSteps($project));
    }

    /**
     * The website's language and direction: what the learner wrote on the <html> tag of their Stage 0 page
     * (<html lang="ar" dir="rtl">), else the language chosen for the project.
     *
     * @return array{lang: string, dir: string}
     */
    public function languageOf(Project $project): array
    {
        return $this->languageFrom($this->stepsWithBuild($project), $project);
    }

    /**
     * @param  Collection<int, StageProgress>  $steps  every step of the project, with its stage and build
     * @return array{lang: string, dir: string}
     */
    private function languageFrom(Collection $steps, Project $project): array
    {
        $stageZero = $steps
            ->first(fn (StageProgress $step): bool => $step->stage->isBuild() && $step->stage->template_id === null && $step->stage->buildSpec !== null);
        $step = $stageZero?->setRelation('project', $project);

        return ($step ? SiteLanguage::fromPage($step->stage->buildSpec->codeFor($step)['html']) : null)
            ?? SiteLanguage::attributes($project->site_language);
    }

    /**
     * @param  array<int, array{html: string, css: string, js: string}>  $parts
     * @param  array{lang: string, dir: string}  $language
     */
    private function join(array $parts, string $title, array $language): string
    {
        $html = $css = $js = [];

        foreach ($parts as $part) {
            $html[] = $this->cleanHtml($part['html']);

            if (trim($part['css']) !== '') {
                $css[] = '<style>'.str_ireplace('</style', '<\/style', $part['css']).'</style>';
            }

            if (trim($part['js']) !== '') {
                $js[] = '<script>'.str_ireplace('</script', '<\/script', $part['js']).'</script>';
            }
        }

        return implode("\n", [
            '<!DOCTYPE html>',
            SiteLanguage::tag($language),
            '<head>',
            '<meta charset="utf-8">',
            '<meta name="viewport" content="width=device-width, initial-scale=1">',
            '<title>'.e($title).'</title>',
            ...$css,
            LogoFont::style(),
            '</head>',
            '<body>',
            ...array_filter($html, fn (string $part): bool => $part !== ''),
            ...$js,
            '</body>',
            '</html>',
        ]);
    }

    private function forFrame(string $page): string
    {
        return Str::replaceFirst('<head>', '<head>'.self::FRAME_LINKS, $this->withPracticeForms($page));
    }

    /**
     * One part's HTML with every tag closed, so an unfinished tag or comment cannot swallow the next part.
     * The <html>, <head> and <body> tags a learner typed are dropped: the page has its own.
     */
    private function cleanHtml(string $html): string
    {
        $html = trim((string) preg_replace(self::LINKED_FILES, '', $html));

        if ($html === '' || ! class_exists(HTMLDocument::class)) {
            return $html;
        }

        return trim(HTMLDocument::createFromString('<!DOCTYPE html><html><head></head><body>'.$html, LIBXML_NOERROR, 'UTF-8')->body->innerHTML);
    }

    /**
     * The saved code of one part ('' where nothing is saved).
     *
     * @return array{html: string, css: string, js: string}
     */
    public static function codeOf(StageProgress $step): array
    {
        return [
            'html' => (string) $step->html_code,
            'css' => (string) $step->css_code,
            'js' => (string) $step->js_code,
        ];
    }

    /**
     * The build steps that are part of the website (not Stage 0), in stage order.
     *
     * @return Collection<int, StageProgress>
     */
    public function siteSteps(Project $project): Collection
    {
        return $this->onSite($this->stepsWithBuild($project));
    }

    /**
     * Every step of the project with its stage and build. One page of a website needs them twice (its parts and its
     * language): they are loaded once for that page and never kept for the next one.
     *
     * @return Collection<int, StageProgress>
     */
    private function stepsWithBuild(Project $project): Collection
    {
        return $this->progress->orderedSteps($project)->loadMissing('stage.buildSpec');
    }

    /**
     * @param  Collection<int, StageProgress>  $steps
     * @return Collection<int, StageProgress>
     */
    private function onSite(Collection $steps): Collection
    {
        return $steps
            ->filter(fn (StageProgress $step): bool => $step->stage->isBuild() && (bool) $step->stage->buildSpec?->include_in_site)
            ->values();
    }

    /**
     * @param  Collection<int, StageProgress>  $steps
     * @return Collection<int, array{html: string, css: string, js: string}>
     */
    private function savedCode(Collection $steps): Collection
    {
        return $steps
            ->map(self::codeOf(...))
            ->reject(fn (array $code): bool => trim(implode('', $code)) === '')
            ->values();
    }
}
