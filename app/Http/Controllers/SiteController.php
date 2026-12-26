<?php

namespace App\Http\Controllers;

use App\Models\Deployment;
use App\Services\SiteAssembler;
use Illuminate\Http\Response;

class SiteController extends Controller
{
    /**
     * Learner code is only ever sent as a page with these headers. "Content-Security-Policy: sandbox" gives it an
     * origin of its own, so it can never use the Aurie session of the person who opens it.
     * allow-popups lets a link with target="_blank" open; allow-popups-to-escape-sandbox lets the opened website
     * (GitHub, LinkedIn) work normally instead of inheriting the sandbox.
     * Never remove it, and never add allow-same-origin, allow-forms (a published page could collect visitors' data;
     * see PracticeForm) or allow-top-navigation.
     */
    public const HEADERS = [
        'Content-Type' => 'text/html; charset=UTF-8',
        'Content-Security-Policy' => 'sandbox allow-scripts allow-popups allow-popups-to-escape-sandbox',
        'X-Robots-Tag' => 'noindex',
        'X-Content-Type-Options' => 'nosniff',
    ];

    /**
     * A published website, open to everyone with the link.
     */
    public function __invoke(string $slug, SiteAssembler $assembler): Response
    {
        $deployment = Deployment::with('project.user')->where('slug', $slug)->whereNotNull('published_at')->firstOrFail();

        abort_if($deployment->project->user->isSuspended(), 404);

        // Pictures resolve when the page is sent: one added after publishing shows, a deleted one stops showing
        return response($assembler->withPracticeForms($assembler->withLogoFont($assembler->withPictures($deployment->html, $deployment->project))), 200, self::HEADERS);
    }
}
