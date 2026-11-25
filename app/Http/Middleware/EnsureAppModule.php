<?php

namespace App\Http\Middleware;

use App\Support\AppContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Locks a module's routes to a single app.
 *
 * The current app (resolved by SetAppContext from the user's app_code, or a
 * super-admin's selected app) must match the module this route belongs to.
 * A different app's admin — e.g. an ngd002 user reaching an ngd001 URL — is
 * bounced to the dashboard, so each login only ever sees its own module's
 * screens and data. Usage: ->middleware('app.module:ngd001').
 */
class EnsureAppModule
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        if (AppContext::code() !== $module) {
            if ($request->expectsJson()) {
                abort(403, 'This module is not available for your app.');
            }

            return redirect()->route('dashboard');
        }

        return $next($request);
    }
}
