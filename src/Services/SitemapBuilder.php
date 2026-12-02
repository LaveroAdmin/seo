<?php

namespace LaveroAdmin\Admin\Seo\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use LaveroAdmin\Admin\Seo\Models\SeoMeta;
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

        return array_values($collected);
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
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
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

        if (isset($redirects[$path])) {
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

        $collected[$absoluteLoc] = [
            'loc'        => $absoluteLoc,
            'lastmod'    => $lastmod,
            'changefreq' => $changefreq,
            'priority'   => number_format($priority, 1, '.', ''),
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
