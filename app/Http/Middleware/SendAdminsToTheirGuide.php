<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The User Guide and its help sheet are for learners and visitors: an admin gets the Admin Guide instead.
 */
class SendAdminsToTheirGuide
{
    public function handle(Request $request, Closure $next): Response
    {
        return $request->user()?->isAdmin() ? to_route('admin.guide') : $next($request);
    }
}
