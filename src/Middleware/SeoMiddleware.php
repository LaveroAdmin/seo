<?php

namespace LaveroAdmin\Admin\Seo\Middleware;

use Closure;
use Illuminate\Http\Request;
use LaveroAdmin\Admin\Seo\Models\SeoNotFoundLog;
use LaveroAdmin\Admin\Seo\Models\SeoSetting;
use LaveroAdmin\Admin\Seo\Seo;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class SeoMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Seo::enabled() || $request->attributes->get('_lavero_seo_handled')) {
            return $next($request);
        }

        $request->attributes->set('_lavero_seo_handled', true);

        // 1. Evaluate redirects before routing/controller execution.
        $redirectResponse = RedirectMiddleware::matchAndRespond($request);
        if ($redirectResponse !== null) {
            return $redirectResponse;
        }

        /** @var \LaveroAdmin\Admin\Seo\Services\SeoManager $seo */
        $seo = app('lavero.seo');
        $seo->reset();

        try {
            /** @var Response $response */
            $response = $next($request);
        } catch (HttpExceptionInterface $e) {
            if ($e->getStatusCode() === 404) {
                static::recordNotFoundIfNeeded($request, null, 404);
            }
            $seo->reset();
            throw $e;
        }

        try {
            if (RedirectMiddleware::isAdminRequest($request)) {
                return $response;
            }

            $status = $response->getStatusCode();

            // 2. Monitor 404 Not Found responses returned directly without throwing.
            if ($status === 404) {
                static::recordNotFoundIfNeeded($request, $response, 404);

                return $response;
            }

            // 3. Optionally inject resolved SEO meta tags into HTML 200 responses if @seoMeta was not rendered.
            if (
                $status === 200
                && !$seo->isRendered()
                && SeoSetting::getBool('auto_inject_meta', false)
                && !$request->ajax()
                && !$request->headers->has('X-PJAX')
                && $this->isHtmlResponse($response)
            ) {
                $content = $response->getContent();
                if (is_string($content) && stripos($content, '</head>') !== false) {
                    $response->setContent($seo->injectIntoHtml($content, $request->getPathInfo()));
                }
            }

            return $response;
        } finally {
            $seo->reset();
        }
    }

    /**
     * Record a 404 occurrence once per request across both middleware and RequestHandled events.
     */
    public static function recordNotFoundIfNeeded(Request $request, ?Response $response = null, ?int $statusCode = null): void
    {
        if (!Seo::enabled() || $request->attributes->get('_lavero_seo_404_logged')) {
            return;
        }

        $status = $statusCode ?? ($response ? $response->getStatusCode() : 0);
        if ($status !== 404) {
            return;
        }

        if (!in_array($request->method(), ['GET', 'HEAD'], true)) {
            return;
        }

        if (RedirectMiddleware::isAdminRequest($request)) {
            return;
        }

        $request->attributes->set('_lavero_seo_404_logged', true);

        SeoNotFoundLog::recordHit(
            $request->getPathInfo(),
            $request->fullUrl(),
            $request->headers->get('referer'),
            $request->userAgent()
        );
    }

    protected function isHtmlResponse(Response $response): bool
    {
        if (!method_exists($response, 'getContent') || !method_exists($response, 'setContent')) {
            return false;
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));

        return $contentType === '' || str_contains($contentType, 'text/html');
    }
}
