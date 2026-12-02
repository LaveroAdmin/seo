<?php

namespace LaveroAdmin\Admin\Seo\Controllers;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use LaveroAdmin\Admin\Seo\Models\SeoSetting;
use LaveroAdmin\Admin\Seo\Services\SitemapBuilder;

class PublicSitemapController extends Controller
{
    public function index(SitemapBuilder $builder): Response
    {
        if (!SeoSetting::getBool('sitemap_enabled', true)) {
            abort(404);
        }

        return response($builder->renderIndexOrSingle(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function page(int $page, SitemapBuilder $builder): Response
    {
        if (!SeoSetting::getBool('sitemap_enabled', true) || $page < 1) {
            abort(404);
        }

        $xml = $builder->renderPage($page);
        if ($xml === null) {
            abort(404);
        }

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
