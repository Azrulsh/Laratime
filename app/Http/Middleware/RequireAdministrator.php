<?php

namespace App\Http\Middleware;

use Closure;

class RequireAdministrator
{
    public function handle($request, Closure $next)
    {
        if (!$request->user() || !$request->user()->isAdministrator()) {
            abort(403);
        }

        return $next($request);
    }
}
