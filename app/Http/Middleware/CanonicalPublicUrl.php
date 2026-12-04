<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SEO: one URL per public page.
 *
 * Search Console reported 27 pages as "Duplicate, Google chose different
 * canonical than user". Besides www.qasimtaxi.be (handled in .htaccess),
 * the same page was also served with a 200 at:
 *   /index.php/areas/hasselt   (canonical tag then pointed at index.php)
 *   /public/areas/hasselt      (project root is the web root on live)
 *   /areas/Hasselt             (slug lookup is case-insensitive in MySQL)
 *   /areas/hasselt/            (trailing slash)
 * Each of those now 301s to the one real URL, keeping the query string.
 * Only GET/HEAD requests are touched, so forms and payment callbacks are
 * never redirected.
 */
class CanonicalPublicUrl
{
    /** First path segments that are never lower-cased (tokens, booking numbers…). */
    private const CASE_SENSITIVE = [
        'admin', 'account', 'driver', 'booking', 'push', 'storage', 'build',
        'reset-password', 'verify-email', 'email', 'livewire', 'api',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $base = $request->getBaseUrl();          // "" on live, "/qasimtaxi" locally
        $path = $request->getPathInfo();          // "/areas/hasselt"
        $changed = false;

        // /index.php/... and /public/... on the live root
        if (preg_match('#^(.*?)/(index\.php|public)$#', $base, $m)) {
            $base = $m[1];
            $changed = true;
        }
        if (preg_match('#^/(index\.php|public)(/.*)?$#', $path, $m)) {
            $path = $m[2] ?? '/';
            $changed = true;
        }

        // Trailing slash
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/') ?: '/';
            $changed = true;
        }

        // Upper-case letters in public page slugs
        $first = strtolower(explode('/', ltrim($path, '/'))[0] ?? '');
        if ($path !== strtolower($path) && ! in_array($first, self::CASE_SENSITIVE, true)) {
            $path = strtolower($path);
            $changed = true;
        }

        if (! $changed) {
            return $next($request);
        }

        $query = $request->getQueryString();
        $target = $request->getSchemeAndHttpHost().$base.$path.($query ? '?'.$query : '');

        return redirect()->to($target, 301);
    }
}
