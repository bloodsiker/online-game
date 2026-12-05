<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class InjectAdminImpersonationBanner
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $adminId = (int) $request->session()->get('admin_impersonator_id', 0);

        if ($adminId < 1 || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content) || stripos($content, '</body>') === false) {
            return $response;
        }

        $banner = view('auth.admin-impersonation-banner')->render();
        $response->setContent((string) preg_replace('/<\/body>/i', $banner.'</body>', $content, 1));

        return $response;
    }
}
