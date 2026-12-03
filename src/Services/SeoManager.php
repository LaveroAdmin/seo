<?php

namespace LaveroAdmin\Admin\Seo\Services;

use Illuminate\Database\Eloquent\Model;
use LaveroAdmin\Admin\Seo\Models\SeoField;
use LaveroAdmin\Admin\Seo\Models\SeoMeta;
use LaveroAdmin\Admin\Seo\Models\SeoModelMeta;
use LaveroAdmin\Admin\Seo\Models\SeoRedirect;
use LaveroAdmin\Admin\Seo\Models\SeoSetting;

class SeoManager
{
    /**
     * Runtime overrides set via seo() helper or controller.
     *
     * @var array<string, mixed>
     */
    protected array $runtime = [];

    /**
     * Runtime JSON-LD payloads.
     *
     * @var array<int, array|string>
     */
    protected array $schemas = [];

    /**
     * Runtime custom/extra SEO field values.
     *
     * @var array<string, mixed>
     */
    protected array $extra = [];

    /**
     * Runtime hreflang alternate URLs keyed by language/region code.
     *
     * @var array<string, string>
     */
    protected array $alternates = [];

    protected ?string $modelClass = null;

    protected bool $rendered = false;

    public function setTitle(string $title, bool $raw = false): self
    {
        $this->runtime['title'] = $title;
        $this->runtime['title_raw'] = $raw;

        return $this;
    }

    public function setDescription(string $description): self
    {
        $this->runtime['description'] = $description;

        return $this;
    }

    public function setKeywords(string $keywords): self
    {
        $this->runtime['keywords'] = $keywords;

        return $this;
    }

    public function setRobots(string $robots): self
    {
        $this->runtime['robots'] = $robots;

        return $this;
    }

    public function setCanonical(string $url): self
    {
        $this->runtime['canonical_url'] = $url;

        return $this;
    }

    public function setOg(array $og): self
    {
        foreach (['og_title', 'og_description', 'og_image', 'og_type'] as $key) {
            $short = str_replace('og_', '', $key);
            if (isset($og[$key])) {
                $this->runtime[$key] = (string) $og[$key];
            } elseif (isset($og[$short])) {
                $this->runtime[$key] = (string) $og[$short];
            }
        }

        return $this;
    }

    public function addSchema(array|string $schema): self
    {
        $this->schemas[] = $schema;

        return $this;
    }

    /**
     * Populate runtime SEO fields from a model using HasSeo or linked seo_model_meta record.
     */
    public function forModel(object $model): self
    {
        $this->modelClass = get_class($model);

        if (method_exists($model, 'getSeoData')) {
            $data = (array) $model->getSeoData();
        } elseif ($model instanceof Model && ($meta = SeoModelMeta::forModel($model))) {
            $data = array_filter([
                'title'          => $meta->title,
                'description'    => $meta->description,
                'keywords'       => $meta->keywords,
                'robots'         => $meta->robots,
                'canonical_url'  => $meta->canonical_url,
                'og_title'       => $meta->og_title,
                'og_description' => $meta->og_description,
                'og_image'       => $meta->og_image,
                'og_type'        => $meta->og_type,
                'schema'         => $meta->schema_json,
                'extra'          => is_array($meta->extra) ? $meta->extra : [],
            ], static fn ($v) => $v !== null && $v !== '' && $v !== []);
        } else {
            $data = [];
        }

        foreach (['title', 'description', 'keywords', 'robots', 'canonical_url', 'og_title', 'og_description', 'og_image', 'og_type'] as $field) {
            if (!empty($data[$field])) {
                $this->runtime[$field] = (string) $data[$field];
            }
        }

        if (!empty($data['schema'])) {
            $this->addSchema($data['schema']);
        }

        if (!empty($data['extra']) && is_array($data['extra'])) {
            $this->extra = array_merge($this->extra, $data['extra']);
        }

        return $this;
    }

    public function setExtra(string $key, mixed $value): self
    {
        $this->extra[$key] = $value;

        return $this;
    }

    /**
     * Set hreflang alternate links (e.g. ['en' => '/en/post', 'ru' => '/ru/post', 'x-default' => '/post']).
     *
     * @param array<string, string> $alternates
     */
    public function setAlternates(array $alternates): self
    {
        foreach ($alternates as $lang => $url) {
            $code = trim((string) $lang);
            $href = trim((string) $url);
            if ($code !== '' && $href !== '') {
                $this->alternates[$code] = $href;
            }
        }

        return $this;
    }

    /**
     * Add a BreadcrumbList JSON-LD schema.
     *
     * @param array<int, array{name: string, url?: string}> $items
     */
    public function addBreadcrumbSchema(array $items): self
    {
        $listItems = [];
        $pos = 1;
        $settings = SeoSetting::allCached();

        foreach ($items as $item) {
            $name = trim((string) ($item['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $entry = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => $name,
            ];
            $itemUrl = trim((string) ($item['url'] ?? ''));
            if ($itemUrl !== '') {
                $entry['item'] = $this->absolutizeUrl($itemUrl, $settings);
            }
            $listItems[] = $entry;
        }

        if (!empty($listItems)) {
            $this->addSchema([
                '@context'        => 'https://schema.org',
                '@type'           => 'BreadcrumbList',
                'itemListElement' => $listItems,
            ]);
        }

        return $this;
    }

    /**
     * Add an Article / BlogPosting JSON-LD schema.
     *
     * @param array<string, mixed> $article
     */
    public function addArticleSchema(array $article): self
    {
        $settings = SeoSetting::allCached();
        $schema = [
            '@context' => 'https://schema.org',
            '@type'    => (string) ($article['type'] ?? 'Article'),
            'headline' => (string) ($article['headline'] ?? $article['title'] ?? ''),
        ];

        if (!empty($article['description'])) {
            $schema['description'] = (string) $article['description'];
        }
        if (!empty($article['url'])) {
            $schema['mainEntityOfPage'] = $this->absolutizeUrl((string) $article['url'], $settings);
        }
        if (!empty($article['image'])) {
            $schema['image'] = $this->absolutizeUrl((string) $article['image'], $settings);
        }
        if (!empty($article['datePublished'])) {
            $schema['datePublished'] = (string) $article['datePublished'];
        }
        if (!empty($article['dateModified'])) {
            $schema['dateModified'] = (string) $article['dateModified'];
        }
        if (!empty($article['author'])) {
            $schema['author'] = is_array($article['author'])
                ? $article['author']
                : ['@type' => 'Person', 'name' => (string) $article['author']];
        }

        return $this->addSchema($schema);
    }

    /**
     * Add a WebSite JSON-LD schema (optionally with SearchAction).
     */
    public function addWebSiteSchema(?string $name = null, ?string $url = null, ?string $searchTarget = null): self
    {
        $settings = SeoSetting::allCached();
        $siteName = trim((string) ($name ?? $settings['site_name'] ?? config('app.name', '')));
        $siteUrl = $this->absolutizeUrl((string) ($url ?: '/'), $settings);

        if ($siteName === '' || $siteUrl === '') {
            return $this;
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type'    => 'WebSite',
            'name'     => $siteName,
            'url'      => $siteUrl,
        ];

        $target = trim((string) ($searchTarget ?? ''));
        if ($target !== '') {
            $schema['potentialAction'] = [
                '@type'       => 'SearchAction',
                'target'      => $this->absolutizeUrl($target, $settings),
                'query-input' => 'required name=search_term_string',
            ];
        }

        return $this->addSchema($schema);
    }

    public function isRendered(): bool
    {
        return $this->rendered;
    }

    public function markRendered(bool $rendered = true): void
    {
        $this->rendered = $rendered;
    }

    public function reset(): void
    {
        $this->runtime = [];
        $this->schemas = [];
        $this->extra = [];
        $this->alternates = [];
        $this->modelClass = null;
        $this->rendered = false;
    }

    /**
     * Resolve effective SEO tags with priority: Runtime > Exact SeoMeta > Wildcard SeoMeta > Global Settings.
     *
     * @return array<string, mixed>
     */
    public function resolve(?string $path = null): array
    {
        $settings = SeoSetting::allCached();
        $resolvedPath = $this->resolveCurrentPath($path);
        $metaRule = SeoMeta::matchPath($resolvedPath) ?? [];

        $siteName = trim((string) ($settings['site_name'] ?? ''));
        if ($siteName === '') {
            $siteName = (string) config('app.name', '');
        }

        $rawTitle = $this->firstNonEmpty([
            $this->runtime['title'] ?? null,
            $metaRule['title'] ?? null,
            $settings['default_title'] ?? null,
        ]);

        $title = $this->formatTitle($rawTitle, $siteName, $settings);

        $description = $this->firstNonEmpty([
            $this->runtime['description'] ?? null,
            $metaRule['description'] ?? null,
            $settings['default_description'] ?? null,
        ]);

        $keywords = $this->firstNonEmpty([
            $this->runtime['keywords'] ?? null,
            $metaRule['keywords'] ?? null,
            $settings['default_keywords'] ?? null,
        ]);

        $robots = $this->firstNonEmpty([
            $this->runtime['robots'] ?? null,
            $metaRule['robots'] ?? null,
            $settings['default_robots'] ?? null,
        ]);

        $canonical = $this->resolveCanonicalUrl($resolvedPath, $metaRule, $settings);

        $ogTitle = $this->firstNonEmpty([
            $this->runtime['og_title'] ?? null,
            $metaRule['og_title'] ?? null,
            $rawTitle !== '' ? $rawTitle : $title,
        ]);

        $ogDescription = $this->firstNonEmpty([
            $this->runtime['og_description'] ?? null,
            $metaRule['og_description'] ?? null,
            $description,
        ]);

        $ogImage = $this->absolutizeUrl($this->firstNonEmpty([
            $this->runtime['og_image'] ?? null,
            $metaRule['og_image'] ?? null,
            $settings['default_og_image'] ?? null,
        ]), $settings);

        $ogType = $this->firstNonEmpty([
            $this->runtime['og_type'] ?? null,
            $metaRule['og_type'] ?? null,
            $settings['default_og_type'] ?? null,
            'website',
        ]);

        $schemas = $this->collectSchemas($metaRule, $settings);

        return [
            'path'                => $resolvedPath,
            'matched_rule'        => $metaRule['url_pattern'] ?? null,
            'matched_type'        => $metaRule['match_type'] ?? null,
            'title'               => $title,
            'description'         => $description,
            'keywords'            => $keywords,
            'robots'              => $robots,
            'canonical_url'       => $canonical,
            'og_title'            => $ogTitle,
            'og_description'      => $ogDescription,
            'og_image'            => $ogImage,
            'og_type'             => $ogType,
            'site_name'           => $siteName,
            'twitter_card'        => (string) ($settings['twitter_card'] ?? 'summary_large_image'),
            'twitter_site'        => trim((string) ($settings['twitter_site'] ?? '')),
            'google_verification' => trim((string) ($settings['google_verification'] ?? '')),
            'yandex_verification' => trim((string) ($settings['yandex_verification'] ?? '')),
            'bing_verification'   => trim((string) ($settings['bing_verification'] ?? '')),
            'schemas'             => $schemas,
        ];
    }

    /**
     * Render HTML meta tags for placement inside <head>.
     *
     * @param array<int, string> $skip Tags to suppress during auto-injection (e.g. ['title', 'description', 'canonical'])
     */
    public function render(?string $path = null, array $skip = []): string
    {
        $this->rendered = true;
        $data = $this->resolve($path);
        $lines = [];

        if ($data['title'] !== '' && !in_array('title', $skip, true)) {
            $lines[] = '<title>' . e($data['title']) . '</title>';
        }
        if ($data['description'] !== '' && !in_array('description', $skip, true)) {
            $lines[] = '<meta name="description" content="' . e($data['description']) . '">';
        }
        if ($data['keywords'] !== '' && !in_array('keywords', $skip, true)) {
            $lines[] = '<meta name="keywords" content="' . e($data['keywords']) . '">';
        }
        if ($data['robots'] !== '' && !in_array('robots', $skip, true)) {
            $lines[] = '<meta name="robots" content="' . e($data['robots']) . '">';
        }
        if ($data['canonical_url'] !== '' && !in_array('canonical', $skip, true)) {
            $lines[] = '<link rel="canonical" href="' . e($data['canonical_url']) . '">';
        }

        if (!empty($this->alternates)) {
            $settings = SeoSetting::allCached();
            foreach ($this->alternates as $lang => $href) {
                $absHref = $this->absolutizeUrl($href, $settings);
                if ($absHref !== '') {
                    $lines[] = '<link rel="alternate" hreflang="' . e($lang) . '" href="' . e($absHref) . '">';
                }
            }
        }

        $verificationMap = [
            'google-site-verification' => $data['google_verification'],
            'yandex-verification'      => $data['yandex_verification'],
            'msvalidate.01'            => $data['bing_verification'],
        ];
        foreach ($verificationMap as $name => $code) {
            if ($code !== '') {
                $lines[] = '<meta name="' . $name . '" content="' . e($code) . '">';
            }
        }

        // OpenGraph tags
        if ($data['og_type'] !== '') {
            $lines[] = '<meta property="og:type" content="' . e($data['og_type']) . '">';
        }
        if ($data['site_name'] !== '') {
            $lines[] = '<meta property="og:site_name" content="' . e($data['site_name']) . '">';
        }
        if ($data['og_title'] !== '') {
            $lines[] = '<meta property="og:title" content="' . e($data['og_title']) . '">';
        }
        if ($data['og_description'] !== '') {
            $lines[] = '<meta property="og:description" content="' . e($data['og_description']) . '">';
        }
        if ($data['canonical_url'] !== '') {
            $lines[] = '<meta property="og:url" content="' . e($data['canonical_url']) . '">';
        }
        if ($data['og_image'] !== '') {
            $lines[] = '<meta property="og:image" content="' . e($data['og_image']) . '">';
        }

        // Twitter Card tags
        if ($data['og_title'] !== '' || $data['og_description'] !== '' || $data['og_image'] !== '') {
            $lines[] = '<meta name="twitter:card" content="' . e($data['twitter_card'] ?: 'summary_large_image') . '">';
            if ($data['twitter_site'] !== '') {
                $lines[] = '<meta name="twitter:site" content="' . e($data['twitter_site']) . '">';
            }
            if ($data['og_title'] !== '') {
                $lines[] = '<meta name="twitter:title" content="' . e($data['og_title']) . '">';
            }
            if ($data['og_description'] !== '') {
                $lines[] = '<meta name="twitter:description" content="' . e($data['og_description']) . '">';
            }
            if ($data['og_image'] !== '') {
                $lines[] = '<meta name="twitter:image" content="' . e($data['og_image']) . '">';
            }
        }

        foreach ($this->renderExtraTags() as $extraLine) {
            $lines[] = $extraLine;
        }

        foreach ($data['schemas'] as $schema) {
            $encoded = json_encode(
                $schema,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            );
            if (is_string($encoded) && $encoded !== '') {
                $lines[] = '<script type="application/ld+json">' . $encoded . '</script>';
            }
        }

        return empty($lines) ? '' : implode("\n    ", $lines);
    }

    /**
     * Render configured dynamic extra SEO fields that define an HTML meta/link tag output.
     *
     * @return array<int, string>
     */
    protected function renderExtraTags(): array
    {
        if (empty($this->extra)) {
            return [];
        }

        $fields = SeoField::getForModel($this->modelClass);
        $lines = [];

        foreach ($fields as $field) {
            $key = (string) ($field['key'] ?? '');
            $tagType = (string) ($field['meta_tag_type'] ?? 'none');
            $tagName = trim((string) ($field['meta_tag_name'] ?? ''));

            if ($key === '' || $tagType === 'none' || $tagName === '' || !array_key_exists($key, $this->extra)) {
                continue;
            }

            $val = $this->extra[$key];
            if ($val === null || $val === '' || $val === false) {
                continue;
            }

            $content = is_bool($val) ? '1' : trim((string) $val);
            if ($content === '') {
                continue;
            }

            if ($tagType === 'property') {
                $lines[] = '<meta property="' . e($tagName) . '" content="' . e($content) . '">';
            } elseif ($tagType === 'http-equiv') {
                $lines[] = '<meta http-equiv="' . e($tagName) . '" content="' . e($content) . '">';
            } elseif ($tagType === 'link_rel') {
                $lines[] = '<link rel="' . e($tagName) . '" href="' . e($content) . '">';
            } else {
                $lines[] = '<meta name="' . e($tagName) . '" content="' . e($content) . '">';
            }
        }

        return $lines;
    }

    /**
     * Inject resolved SEO tags before </head> when auto-injection is enabled and @seoMeta was not already called.
     */
    public function injectIntoHtml(string $html, ?string $path = null): string
    {
        if ($this->rendered || stripos($html, '</head>') === false) {
            return $html;
        }

        $skip = [];
        if (preg_match('/<title\b[^>]*>.*?<\/title>/is', $html) === 1) {
            $skip[] = 'title';
        }
        if (preg_match('/<meta\b[^>]*name=["\']description["\']/i', $html) === 1) {
            $skip[] = 'description';
        }
        if (preg_match('/<meta\b[^>]*name=["\']keywords["\']/i', $html) === 1) {
            $skip[] = 'keywords';
        }
        if (preg_match('/<meta\b[^>]*name=["\']robots["\']/i', $html) === 1) {
            $skip[] = 'robots';
        }
        if (preg_match('/<link\b[^>]*rel=["\']canonical["\']/i', $html) === 1) {
            $skip[] = 'canonical';
        }

        $tags = $this->render($path, $skip);
        if ($tags === '') {
            return $html;
        }

        return (string) preg_replace('/<\/head>/i', "    {$tags}\n</head>", $html, 1);
    }

    protected function resolveCurrentPath(?string $path): string
    {
        if ($path !== null) {
            return SeoRedirect::normalizePath($path);
        }

        if (app()->bound('request')) {
            return SeoRedirect::normalizePath((string) request()->getPathInfo());
        }

        return '/';
    }

    protected function formatTitle(string $rawTitle, string $siteName, array $settings): string
    {
        if (!empty($this->runtime['title_raw'])) {
            return $rawTitle;
        }

        if ($rawTitle === '') {
            return $siteName;
        }

        if ($siteName === '' || $rawTitle === $siteName) {
            return $rawTitle;
        }

        $template = trim((string) ($settings['title_template'] ?? '{title} {separator} {site_name}'));
        if ($template === '') {
            return $rawTitle;
        }

        $separator = trim((string) ($settings['title_separator'] ?? '—'));

        return trim(str_replace(
            ['{title}', '{separator}', '{site_name}'],
            [$rawTitle, $separator, $siteName],
            $template
        ));
    }

    protected function resolveCanonicalUrl(string $path, array $metaRule, array $settings): string
    {
        $explicit = $this->firstNonEmpty([
            $this->runtime['canonical_url'] ?? null,
            $metaRule['canonical_url'] ?? null,
        ]);

        if ($explicit !== '') {
            return $this->absolutizeUrl($explicit, $settings);
        }

        if (in_array(strtolower((string) ($settings['auto_canonical'] ?? '1')), ['0', 'false', 'off'], true)) {
            return '';
        }

        return $this->absolutizeUrl($path, $settings);
    }

    protected function absolutizeUrl(string $url, array $settings): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $trimmed)) {
            return $trimmed;
        }

        $base = rtrim(trim((string) ($settings['canonical_base'] ?? '')), '/');
        if ($base === '') {
            return url($trimmed);
        }

        return $base . '/' . ltrim($trimmed, '/');
    }

    /**
     * Collect Organization JSON-LD (if enabled), page schema_json, and runtime schemas.
     *
     * @return array<int, array>
     */
    protected function collectSchemas(array $metaRule, array $settings): array
    {
        $result = [];

        if (!in_array(strtolower((string) ($settings['org_schema_enabled'] ?? '0')), ['0', 'false', 'off', ''], true)) {
            $orgName = trim((string) ($settings['org_name'] ?? ''));
            if ($orgName !== '') {
                $orgSchema = [
                    '@context' => 'https://schema.org',
                    '@type'    => 'Organization',
                    'name'     => $orgName,
                    'url'      => $this->absolutizeUrl((string) ($settings['org_url'] ?: '/'), $settings),
                ];
                if (!empty($settings['org_logo'])) {
                    $orgSchema['logo'] = $this->absolutizeUrl((string) $settings['org_logo'], $settings);
                }
                $result[] = $orgSchema;
            }
        }

        if (!in_array(strtolower((string) ($settings['website_schema_enabled'] ?? '0')), ['0', 'false', 'off', ''], true)) {
            $wsName = trim((string) ($settings['site_name'] ?? config('app.name', '')));
            if ($wsName !== '') {
                $wsSchema = [
                    '@context' => 'https://schema.org',
                    '@type'    => 'WebSite',
                    'name'     => $wsName,
                    'url'      => $this->absolutizeUrl('/', $settings),
                ];
                $searchUrl = trim((string) ($settings['website_search_url'] ?? ''));
                if ($searchUrl !== '') {
                    $wsSchema['potentialAction'] = [
                        '@type'       => 'SearchAction',
                        'target'      => $this->absolutizeUrl($searchUrl, $settings),
                        'query-input' => 'required name=search_term_string',
                    ];
                }
                $result[] = $wsSchema;
            }
        }

        if (!empty($metaRule['schema_json'])) {
            $decoded = json_decode((string) $metaRule['schema_json'], true);
            if (is_array($decoded)) {
                $result[] = $decoded;
            }
        }

        foreach ($this->schemas as $item) {
            if (is_array($item)) {
                $result[] = $item;
            } elseif (is_string($item)) {
                $decoded = json_decode($item, true);
                if (is_array($decoded)) {
                    $result[] = $decoded;
                }
            }
        }

        return $result;
    }

    /**
     * @param array<int, mixed> $candidates
     */
    protected function firstNonEmpty(array $candidates): string
    {
        foreach ($candidates as $candidate) {
            if ($candidate === null) {
                continue;
            }
            $value = trim((string) $candidate);
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }
}
