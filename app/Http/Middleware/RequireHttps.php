<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('ops.force_https') && !$request->isSecure()) {
            return redirect()->secure($request->getRequestUri(), 302);
        }

        return $next($request);
    }
}
