<?php

namespace App\Http\Middleware;

use App\Cms\Core\Security\UrlSafety;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $hosts = array_filter([parse_url(config('app.url'), PHP_URL_HOST), ...config('security.trusted_hosts', [])]);
        if (!in_array(strtolower($request->getHost()), array_map('strtolower', $hosts), true)) abort(400);
        $response = $next($request);
        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if ($request->isSecure() && app()->environment('production')) $headers->set('Strict-Transport-Security', 'max-age=31536000');
        $admin = $request->is('admin','admin/*','livewire/*');
        if ($admin) $headers->set('Cache-Control','private, no-store');
        if (str_contains((string) $headers->get('Content-Type'), 'text/html')) {
            $origins = array_filter(array_map([UrlSafety::class,'httpsOrigin'], config('security.csp_image_origins', [])));
            $img = implode(' ', ["'self'", 'data:', 'blob:', ...$origins]);
            $policy = "default-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src {$img}; font-src 'self' data:; connect-src 'self'";
            // Admin/Livewire and dev Vite remain report-only until browser compatibility is proven.
            $enforce = !$admin && !app()->environment('local','testing') && config('security.csp_mode') === 'enforce';
            $headers->set($enforce ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only', $policy);
        }
        return $response;
    }
}
