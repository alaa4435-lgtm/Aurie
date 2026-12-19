<?php

namespace App\Http\Controllers;

use App\Models\Deployment;
use Illuminate\Http\Response;

class SiteController extends Controller
{
    /**
     * Learner code is only ever sent as a page with these headers. "Content-Security-Policy: sandbox allow-scripts"
     * gives it an origin of its own, so it can never use the Aurie session of the person who opens it.
     * Never remove it or add allow-same-origin.
     */
    public const HEADERS = [
        'Content-Type' => 'text/html; charset=UTF-8',
        'Content-Security-Policy' => 'sandbox allow-scripts',
        'X-Robots-Tag' => 'noindex',
        'X-Content-Type-Options' => 'nosniff',
    ];

    /**
     * A published website, open to everyone with the link.
     */
    public function __invoke(string $slug): Response
    {
        $deployment = Deployment::with('project.user')->where('slug', $slug)->whereNotNull('published_at')->firstOrFail();

        abort_if($deployment->project->user->isSuspended(), 404);

        return response($deployment->html, 200, self::HEADERS);
    }
}
