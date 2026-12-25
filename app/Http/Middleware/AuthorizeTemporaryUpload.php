<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

final class AuthorizeTemporaryUpload
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->allows('media.write'), 403);
        abort_if(config('security.require_mfa') && !$request->user()->getAppAuthenticationSecret(),403);
        $key = 'cms-temp-upload:'.$request->user()->id;
        abort_if(RateLimiter::tooManyAttempts($key, 12), 429);
        RateLimiter::hit($key, 60);
        return $next($request);
    }
}
