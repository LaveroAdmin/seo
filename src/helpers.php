<?php

use LaveroAdmin\Admin\Seo\Services\SeoManager;

if (!function_exists('seo')) {
    /**
     * Access the LaveroAdmin SEO manager singleton.
     */
    function seo(): SeoManager
    {
        return app('lavero.seo');
    }
}
