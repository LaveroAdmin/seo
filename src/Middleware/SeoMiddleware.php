<?php

namespace LaveroAdmin\Admin\Seo\Middleware;

use Closure;
use Illuminate\Http\Request;
use LaveroAdmin\Admin\Seo\Models\SeoNotFoundLog;
use LaveroAdmin\Admin\Seo\Models\SeoSetting;
use Symfony\Component\HttpFoundation\Response;

class SeoMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Evaluate redirects before routing/controller execution.
        $redirectResponse = RedirectMiddleware::matchAndRespond($request);
        if ($redirectResponse !== null) {
            return $redirectResponse;
        }

        /** @var \LaveroAdmin\Admin\Seo\Services\SeoManager $seo */
        $seo = app('lavero.seo');
        $seo->reset();

        /** @var Response $response */
        $response = $next($request);

        try {
            if (RedirectMiddleware::isAdminRequest($request)) {
                return $response;
            }

            $status = $response->getStatusCode();

            // 2. Monitor 404 Not Found responses on GET/HEAD requests.
            if ($status === 404 && in_array($request->method(), ['GET', 'HEAD'], true)) {
                SeoNotFoundLog::recordHit(
                    $request->getPathInfo(),
                    $request->fullUrl(),
                    $request->headers->get('referer'),
                    $request->userAgent()
                );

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

    protected function isHtmlResponse(Response $response): bool
    {
        if (!method_exists($response, 'getContent') || !method_exists($response, 'setContent')) {
            return false;
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));

        return $contentType === '' || str_contains($contentType, 'text/html');
    }
}
