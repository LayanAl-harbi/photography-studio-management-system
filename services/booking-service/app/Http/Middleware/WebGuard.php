<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware('web.guard')  or  ->middleware('web.guard:admin,photographer') */
class WebGuard
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = session('user');

        if (!$user) {
            session(['intended' => $request->fullUrl()]);
            return redirect('/login');
        }

        if ($roles && !in_array($user['role'], $roles, true)) {
            abort(403, __('You do not have permission to access this page.'));
        }

        return $next($request);
    }
}
