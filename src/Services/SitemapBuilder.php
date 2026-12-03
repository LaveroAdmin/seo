<?php

namespace LaveroAdmin\Admin\Seo\Services;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use LaveroAdmin\Admin\Seo\Models\SeoMeta;
use LaveroAdmin\Admin\Seo\Models\SeoModelMeta;
use LaveroAdmin\Admin\Seo\Models\SeoRedirect;
use LaveroAdmin\Admin\Seo\Models\SeoSetting;
use LaveroAdmin\Admin\Seo\Models\SeoSitemapUrl;

class SitemapBuilder
{
    public const CACHE_KEY = 'lavero_seo_sitemap_v1';
    public const MAX_URLS_PER_FILE = 10000;

    /**
     * Programmatically registered sitemap URL providers.
     *
     * @var array<string, Closure>
     */
    protected static array $sources = [];

    /**
     * Register a dynamic URL source callback for sitemap.xml generation.
     *
     * Callback may return iterable items as URL strings or associative arrays:
     * ['loc' => '/page', 'lastmod' => '2026-12-01', 'changefreq' => 'weekly', 'priority' => 0.8]
     */
    public static function registerSource(string $key, Closure $resolver): void
    {
        static::$sources[$key] = $resolver;
    }

    /**
     * Register an Eloquent model as a sitemap.xml source with automatic SeoModelMeta filtering and priority/changefreq.
     *
     * @param class-string<Model> $modelClass
     */
    public static function registerModelSource(string $key, string $modelClass, Closure $urlResolver, ?Closure $queryModifier = null): void
    {
        static::registerSource($key, static function () use ($modelClass, $urlResolver, $queryModifier): array {
            if (!class_exists($modelClass)) {
                return [];
            }

            $query = $modelClass::query();
            if ($queryModifier !== null) {
                $queryModifier($query);
            }

            $entries = [];
            $hasMetaTable = false;
            $metaTable = '';
            $metaConn = null;
            try {
                $metaInstance = new SeoModelMeta();
                $metaTable = $metaInstance->getTable();
                $metaConn = $metaInstance->getConnectionName();
                $hasMetaTable = Schema::connection($metaConn)->hasTable($metaTable);
            } catch (\Throwable) {
            }

            foreach ($query->lazy(200)->chunk(200) as $chunk) {
                $first = $chunk->first();
                if (!$first instanceof Model) {
                    continue;
                }

                $morphType = $first->getMorphClass();
                $metaByKey = [];
                if ($hasMetaTable) {
                    try {
                        $ids = $chunk->map(static fn ($m) => (string) $m->getKey())->all();
                        $metaByKey = SeoModelMeta::where('seoable_type', $morphType)
                            ->whereIn('seoable_id', $ids)
                            ->get()
                            ->keyBy('seoable_id')
                            ->all();
                    } catch (\Throwable) {
                    }
                }

                foreach ($chunk as $item) {
                    if (!$item instanceof Model) {
                        continue;
                    }

                    $meta = $metaByKey[(string) $item->getKey()] ?? null;
                    if ($meta instanceof SeoModelMeta) {
                        if (!$meta->sitemap_include) {
                            continue;
                        }
                        if (str_contains(strtolower((string) ($meta->robots ?? '')), 'noindex')) {
                            continue;
                        }
                    }

                    $resolved = $urlResolver($item, $meta);
                    if ($resolved === null || $resolved === false || $resolved === '') {
                        continue;
                    }

                    $entry = is_string($resolved) ? ['loc' => $resolved] : (array) $resolved;
                    if ($meta instanceof SeoModelMeta) {
                        $entry['priority'] = $entry['priority'] ?? $meta->sitemap_priority;
                        $entry['changefreq'] = $entry['changefreq'] ?? $meta->sitemap_changefreq;
                    }
                    if (!isset($entry['lastmod']) && isset($item->updated_at) && $item->updated_at) {
                        $entry['lastmod'] = method_exists($item->updated_at, 'toAtomString')
                            ? $item->updated_at->toAtomString()
                            : (string) $item->updated_at;
                    }

                    $entries[] = $entry;
                }
            }

            return $entries;
        });
    }

    /**
     * @return array<int, string>
     */
    public static function getRegisteredSourceKeys(): array
    {
        $configSources = array_keys((array) config('admin.extensions.seo.sitemap.sources', []));

        return array_values(array_unique(array_merge(array_keys(static::$sources), $configSources)));
    }

    public static function flushCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable) {
        }
    }

    /**
     * Collect normalized, deduplicated, indexable URL entries across all configured sources.
     *
     * @return array<int, array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    public function collectEntries(): array
    {
        $settings = SeoSetting::allCached();
        $baseUrl = rtrim(trim((string) ($settings['canonical_base'] ?? '')), '/');
        if ($baseUrl === '') {
            $baseUrl = rtrim(url('/'), '/');
        }

        $redirects = SeoRedirect::getCachedRules()['exact'] ?? [];
        $metaRules = SeoMeta::getCachedRules()['exact'] ?? [];
        $excluded = $this->parseExcludedPatterns((string) ($settings['sitemap_exclude_paths'] ?? ''));

        $collected = [];

        if (SeoSetting::getBool('sitemap_include_home', true)) {
            $this->appendEntry($collected, ['loc' => '/'], $baseUrl, $redirects, $metaRules, $excluded);
        }

        $this->collectDatabaseEntries($collected, $baseUrl, $redirects, $metaRules, $excluded);

        if (SeoSetting::getBool('sitemap_include_meta', true)) {
            foreach ($metaRules as $path => $rule) {
                $this->appendEntry($collected, [
                    'loc'        => $path,
                    'changefreq' => 'weekly',
                    'priority'   => '0.6',
                ], $baseUrl, $redirects, $metaRules, $excluded);
            }
        }

        foreach ($this->resolveDynamicSources() as $item) {
            $entry = is_string($item) ? ['loc' => $item] : (is_array($item) ? $item : null);
            if ($entry !== null) {
                $this->appendEntry($collected, $entry, $baseUrl, $redirects, $metaRules, $excluded);
            }
        }

        if (SeoSetting::getBool('sitemap_auto_routes', false)) {
            foreach ($this->discoverPublicRoutePaths() as $routePath) {
                $this->appendEntry($collected, [
                    'loc'        => $routePath,
                    'changefreq' => 'weekly',
                    'priority'   => '0.6',
                ], $baseUrl, $redirects, $metaRules, $excluded);
            }
        }

        return array_values($collected);
    }

    /**
     * Discover static public GET routes registered in the Laravel router.
     *
     * @return array<int, string>
     */
    public function discoverPublicRoutePaths(): array
    {
        if (!app()->bound('router')) {
            return [];
        }

        $adminPrefix = trim((string) config('admin.route.prefix', 'admin'), '/');
        $skipPrefixes = array_values(array_filter([
            $adminPrefix,
            'api',
            'sanctum',
            '_ignition',
            'ignition',
            '_debugbar',
            'livewire',
            'horizon',
            'telescope',
            'storage',
            'vendor',
        ], static fn (string $v) => $v !== ''));

        $skipExact = ['/up', '/robots.txt', '/sitemap.xml', '/login', '/logout', '/register', '/forgot-password', '/reset-password'];

        $paths = [];
        try {
            foreach (Route::getRoutes()->getRoutes() as $route) {
                if (!in_array('GET', $route->methods(), true) || $route->isFallback) {
                    continue;
                }

                $uri = (string) $route->uri();
                if (str_contains($uri, '{') || str_contains($uri, '}')) {
                    continue;
                }

                $cleanUri = trim($uri, '/');
                if ($cleanUri !== '') {
                    $firstSeg = explode('/', $cleanUri)[0];
                    if (in_array($firstSeg, $skipPrefixes, true)) {
                        continue;
                    }
                    if (preg_match('/^sitemap(-\d+)?\.xml$/i', $cleanUri)) {
                        continue;
                    }
                }

                $middlewares = array_map('strtolower', (array) $route->gatherMiddleware());
                $isProtected = false;
                foreach ($middlewares as $mw) {
                    if ($mw === 'auth' || str_starts_with($mw, 'auth:') || str_contains($mw, 'admin.auth') || $mw === 'admin') {
                        $isProtected = true;
                        break;
                    }
                }
                if ($isProtected) {
                    continue;
                }

                $normalized = SeoRedirect::normalizePath('/' . $cleanUri);
                if (in_array($normalized, $skipExact, true)) {
                    continue;
                }

                $paths[$normalized] = $normalized;
            }
        } catch (\Throwable) {
        }

        return array_values($paths);
    }

    /**
     * Discover public routes and active exact SeoMeta rules into seo_sitemap_urls table.
     */
    public function discoverToDatabase(): int
    {
        $model = new SeoSitemapUrl();
        $conn = $model->getConnectionName();
        if (!Schema::connection($conn)->hasTable($model->getTable())) {
            return 0;
        }

        $candidates = [];
        foreach ($this->discoverPublicRoutePaths() as $path) {
            $candidates[$path] = ['priority' => 0.6, 'changefreq' => 'weekly'];
        }

        foreach (SeoMeta::getCachedRules()['exact'] ?? [] as $path => $rule) {
            if (!str_contains(strtolower((string) ($rule['robots'] ?? '')), 'noindex')) {
                $candidates[$path] = $candidates[$path] ?? ['priority' => 0.7, 'changefreq' => 'weekly'];
            }
        }

        $redirects = SeoRedirect::getCachedRules()['exact'] ?? [];
        $added = 0;

        foreach ($candidates as $path => $meta) {
            if ($path === '/' || isset($redirects[$path]) || SeoRedirect::matchRequestPath($path) !== null) {
                continue;
            }

            $exists = SeoSitemapUrl::where('path', $path)->exists();
            if (!$exists) {
                SeoSitemapUrl::create([
                    'path'       => $path,
                    'changefreq' => $meta['changefreq'],
                    'priority'   => $meta['priority'],
                    'is_active'  => true,
                ]);
                $added++;
            }
        }

        if ($added > 0) {
            static::flushCache();
        }

        return $added;
    }

    /**
     * Return cached XML map keyed by 'index' and 'pages' (1-based).
     *
     * @return array{index: string, pages: array<int, string>, total_urls: int, generated_at: string}
     */
    public function buildCached(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn () => $this->compileXmlPayload());
        } catch (\Throwable) {
            return $this->compileXmlPayload();
        }
    }

    public function renderIndexOrSingle(): string
    {
        $payload = $this->buildCached();

        return $payload['index'];
    }

    public function renderPage(int $page): ?string
    {
        $payload = $this->buildCached();

        return $payload['pages'][$page] ?? null;
    }

    protected function compileXmlPayload(): array
    {
        $entries = $this->collectEntries();
        $total = count($entries);
        $settings = SeoSetting::allCached();
        $baseUrl = rtrim(trim((string) ($settings['canonical_base'] ?? '')), '/');
        if ($baseUrl === '') {
            $baseUrl = rtrim(url('/'), '/');
        }

        if ($total <= self::MAX_URLS_PER_FILE) {
            $xml = $this->renderUrlSetXml($entries);

            return [
                'index'        => $xml,
                'pages'        => [1 => $xml],
                'total_urls'   => $total,
                'generated_at' => now()->toIso8601String(),
            ];
        }

        $chunks = array_chunk($entries, self::MAX_URLS_PER_FILE);
        $pages = [];
        foreach ($chunks as $idx => $chunk) {
            $pages[$idx + 1] = $this->renderUrlSetXml($chunk);
        }

        $nowIso = now()->toIso8601String();
        $indexLines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];
        foreach (array_keys($pages) as $pageNum) {
            $loc = htmlspecialchars($baseUrl . '/sitemap-' . $pageNum . '.xml', ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $indexLines[] = '  <sitemap>';
            $indexLines[] = "    <loc>{$loc}</loc>";
            $indexLines[] = "    <lastmod>{$nowIso}</lastmod>";
            $indexLines[] = '  </sitemap>';
        }
        $indexLines[] = '</sitemapindex>';

        return [
            'index'        => implode("\n", $indexLines) . "\n",
            'pages'        => $pages,
            'total_urls'   => $total,
            'generated_at' => $nowIso,
        ];
    }

    /**
     * @param array<int, array{loc: string, lastmod: ?string, changefreq: string, priority: string}> $entries
     */
    protected function renderUrlSetXml(array $entries): string
    {
        $hasAlternates = false;
        foreach ($entries as $entry) {
            if (!empty($entry['alternates'])) {
                $hasAlternates = true;
                break;
            }
        }

        $rootOpen = $hasAlternates
            ? '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'
            : '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            $rootOpen,
        ];

        foreach ($entries as $entry) {
            $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $lines[] = '  <url>';
            $lines[] = "    <loc>{$loc}</loc>";
            if (!empty($entry['lastmod'])) {
                $lastmod = htmlspecialchars((string) $entry['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $lines[] = "    <lastmod>{$lastmod}</lastmod>";
            }
            $lines[] = '    <changefreq>' . htmlspecialchars($entry['changefreq'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</changefreq>';
            $lines[] = '    <priority>' . htmlspecialchars($entry['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</priority>';
            if (!empty($entry['alternates']) && is_array($entry['alternates'])) {
                foreach ($entry['alternates'] as $lang => $altHref) {
                    $langEsc = htmlspecialchars((string) $lang, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $hrefEsc = htmlspecialchars((string) $altHref, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $lines[] = "    <xhtml:link rel=\"alternate\" hreflang=\"{$langEsc}\" href=\"{$hrefEsc}\" />";
                }
            }
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines) . "\n";
    }

    protected function collectDatabaseEntries(
        array &$collected,
        string $baseUrl,
        array $redirects,
        array $metaRules,
        array $excluded
    ): void {
        try {
            $model = new SeoSitemapUrl();
            $conn = $model->getConnectionName();
            if (!Schema::connection($conn)->hasTable($model->getTable())) {
                return;
            }

            foreach (SeoSitemapUrl::where('is_active', true)->orderBy('id')->get() as $row) {
                $this->appendEntry($collected, [
                    'loc'        => (string) $row->path,
                    'lastmod'    => $row->lastmod?->toAtomString(),
                    'changefreq' => (string) ($row->changefreq ?: 'weekly'),
                    'priority'   => number_format((float) $row->priority, 1, '.', ''),
                ], $baseUrl, $redirects, $metaRules, $excluded);
            }
        } catch (\Throwable) {
        }
    }

    /**
     * @return array<int, mixed>
     */
    protected function resolveDynamicSources(): array
    {
        $items = [];

        foreach (static::$sources as $resolver) {
            try {
                $resolved = $resolver();
                if (is_iterable($resolved)) {
                    foreach ($resolved as $entry) {
                        $items[] = $entry;
                    }
                }
            } catch (\Throwable) {
            }
        }

        $configSources = (array) config('admin.extensions.seo.sitemap.sources', []);
        foreach ($configSources as $source) {
            try {
                if (is_callable($source)) {
                    $resolved = $source();
                    if (is_iterable($resolved)) {
                        foreach ($resolved as $entry) {
                            $items[] = $entry;
                        }
                    }
                } elseif (is_string($source) && class_exists($source) && method_exists($source, 'getSitemapEntries')) {
                    $resolved = $source::getSitemapEntries();
                    if (is_iterable($resolved)) {
                        foreach ($resolved as $entry) {
                            $items[] = $entry;
                        }
                    }
                }
            } catch (\Throwable) {
            }
        }

        return $items;
    }

    protected function appendEntry(
        array &$collected,
        array $raw,
        string $baseUrl,
        array $redirects,
        array $metaRules,
        array $excluded
    ): void {
        $locInput = trim((string) ($raw['loc'] ?? ''));
        if ($locInput === '') {
            return;
        }

        $path = SeoRedirect::normalizePath($locInput);

        if (isset($redirects[$path]) || SeoRedirect::matchRequestPath($path) !== null) {
            return;
        }

        $robotsMeta = strtolower((string) ($metaRules[$path]['robots'] ?? ''));
        if (str_contains($robotsMeta, 'noindex')) {
            return;
        }

        foreach ($excluded as $pattern) {
            if (str_contains($pattern, '*')) {
                if (@preg_match(SeoRedirect::wildcardToRegex($pattern), $path) === 1) {
                    return;
                }
            } elseif (SeoRedirect::normalizePath($pattern) === $path) {
                return;
            }
        }

        $absoluteLoc = preg_match('#^https?://#i', $locInput)
            ? $locInput
            : ($path === '/' ? $baseUrl . '/' : $baseUrl . $path);

        $priority = isset($raw['priority']) ? max(0.0, min(1.0, (float) $raw['priority'])) : 0.5;
        $changefreq = (string) ($raw['changefreq'] ?? 'weekly');
        $allowedFreqs = ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'];
        if (!in_array($changefreq, $allowedFreqs, true)) {
            $changefreq = 'weekly';
        }

        $lastmod = null;
        if (!empty($raw['lastmod'])) {
            $ts = strtotime((string) $raw['lastmod']);
            if ($ts !== false) {
                $lastmod = date(DATE_ATOM, $ts);
            }
        }

        $alternates = [];
        if (!empty($raw['alternates']) && is_array($raw['alternates'])) {
            foreach ($raw['alternates'] as $lang => $altUrl) {
                $langCode = trim((string) $lang);
                $altTrimmed = trim((string) $altUrl);
                if ($langCode !== '' && $altTrimmed !== '') {
                    $alternates[$langCode] = preg_match('#^https?://#i', $altTrimmed)
                        ? $altTrimmed
                        : ($altTrimmed === '/' ? $baseUrl . '/' : $baseUrl . '/' . ltrim($altTrimmed, '/'));
                }
            }
        }

        $collected[$absoluteLoc] = [
            'loc'        => $absoluteLoc,
            'lastmod'    => $lastmod,
            'changefreq' => $changefreq,
            'priority'   => number_format($priority, 1, '.', ''),
            'alternates' => $alternates,
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function parseExcludedPatterns(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];

        return array_values(array_filter(array_map('trim', $lines), static fn (string $v) => $v !== ''));
    }
}
