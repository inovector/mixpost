<?php

namespace Inovector\Mixpost\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inovector\Mixpost\Concerns\UsesAuth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    use UsesAuth;

    public function handle(Request $request, Closure $next): Response
    {
        if (self::getAuthGuard()->check()) {
            return redirect()->route('mixpost.dashboard');
        }

        return $next($request);
    }
}
