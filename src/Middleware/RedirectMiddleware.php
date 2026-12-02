<?php

namespace LaveroAdmin\Admin\Seo\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use LaveroAdmin\Admin\Seo\Models\SeoRedirect;
use LaveroAdmin\Admin\Seo\Seo;
use Symfony\Component\HttpFoundation\Response;

class RedirectMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $redirectResponse = static::matchAndRespond($request);
        if ($redirectResponse !== null) {
            return $redirectResponse;
        }

        return $next($request);
    }

    /**
     * Check whether the incoming GET/HEAD request hits an active redirect rule and return a Response.
     */
    public static function matchAndRespond(Request $request): ?Response
    {
        if (!Seo::enabled() || $request->attributes->get('_lavero_seo_redirect_checked')) {
            return null;
        }

        $request->attributes->set('_lavero_seo_redirect_checked', true);

        if (!in_array($request->method(), ['GET', 'HEAD'], true)) {
            return null;
        }

        if (static::isAdminRequest($request)) {
            return null;
        }

        $matched = SeoRedirect::matchRequestPath($request->getPathInfo());
        if ($matched === null) {
            return null;
        }

        $rule = $matched['rule'];
        $matches = $matched['matches'];
        $status = (int) ($rule['status_code'] ?? 301);

        try {
            SeoRedirect::where('id', $rule['id'])->update([
                'hits'        => DB::raw('hits + 1'),
                'last_hit_at' => now(),
            ]);
        } catch (\Throwable) {
        }

        if ($status === 410) {
            return response('Gone', 410);
        }

        $target = SeoRedirect::buildTargetUrl($rule, $matches, $request->getQueryString());
        $redirectStatus = in_array($status, [301, 302, 307, 308], true) ? $status : 301;

        return redirect()->to($target, $redirectStatus);
    }

    public static function isAdminRequest(Request $request): bool
    {
        $prefix = trim((string) config('admin.route.prefix', 'admin'), '/');
        if ($prefix === '') {
            return false;
        }

        return $request->is($prefix, $prefix . '/*');
    }
}
