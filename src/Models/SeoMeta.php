<?php

namespace LaveroAdmin\Admin\Seo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SeoMeta extends Model
{
    public const CACHE_KEY = 'lavero_seo_meta_v1';

    public const MATCH_EXACT = 'exact';
    public const MATCH_WILDCARD = 'wildcard';

    protected $fillable = [
        'url_pattern',
        'match_type',
        'title',
        'raw_title',
        'description',
        'keywords',
        'robots',
        'canonical_url',
        'og_title',
        'og_description',
        'og_image',
        'og_type',
        'twitter_card',
        'twitter_title',
        'twitter_description',
        'schema_json',
        'priority',
        'is_active',
    ];

    protected $casts = [
        'raw_title' => 'boolean',
        'priority'  => 'integer',
        'is_active' => 'boolean',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->setConnection(config('admin.database.connection') ?: config('database.default'));
        $this->setTable(config('admin.extensions.seo.meta_table', 'seo_meta'));
    }

    /**
     * Load active URL meta rules grouped into exact lookups and ordered wildcard patterns.
     *
     * @return array{exact: array<string, array>, wildcards: array<int, array>}
     */
    public static function getCachedRules(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, function (): array {
                $instance = new static();
                $conn = $instance->getConnectionName();
                if (!Schema::connection($conn)->hasTable($instance->getTable())) {
                    return ['exact' => [], 'wildcards' => []];
                }

                $exact = [];
                $wildcards = [];

                $rows = static::where('is_active', true)
                    ->orderByDesc('priority')
                    ->orderByDesc('id')
                    ->get();

                foreach ($rows as $row) {
                    $pattern = SeoRedirect::normalizePath((string) $row->url_pattern);
                    $data = [
                        'id'             => (int) $row->id,
                        'url_pattern'    => $pattern,
                        'match_type'     => (string) ($row->match_type ?: self::MATCH_EXACT),
                        'title'               => (string) ($row->title ?? ''),
                        'raw_title'           => (bool) ($row->raw_title ?? false),
                        'description'         => (string) ($row->description ?? ''),
                        'keywords'            => (string) ($row->keywords ?? ''),
                        'robots'              => (string) ($row->robots ?? ''),
                        'canonical_url'       => (string) ($row->canonical_url ?? ''),
                        'og_title'            => (string) ($row->og_title ?? ''),
                        'og_description'      => (string) ($row->og_description ?? ''),
                        'og_image'            => (string) ($row->og_image ?? ''),
                        'og_type'             => (string) ($row->og_type ?? ''),
                        'twitter_card'        => (string) ($row->twitter_card ?? ''),
                        'twitter_title'       => (string) ($row->twitter_title ?? ''),
                        'twitter_description' => (string) ($row->twitter_description ?? ''),
                        'schema_json'         => (string) ($row->schema_json ?? ''),
                        'priority'            => (int) $row->priority,
                    ];

                    if ($data['match_type'] === self::MATCH_WILDCARD) {
                        $wildcards[] = $data;
                    } else {
                        $exact[$pattern] = $data;
                    }
                }

                return ['exact' => $exact, 'wildcards' => $wildcards];
            });
        } catch (\Throwable) {
            return ['exact' => [], 'wildcards' => []];
        }
    }

    /**
     * Match a request path against active exact and wildcard meta rules.
     */
    public static function matchPath(string $path): ?array
    {
        $rules = static::getCachedRules();
        $normalized = SeoRedirect::normalizePath($path);

        if (isset($rules['exact'][$normalized])) {
            return $rules['exact'][$normalized];
        }

        foreach ($rules['wildcards'] as $rule) {
            $regex = SeoRedirect::wildcardToRegex((string) $rule['url_pattern']);
            if (@preg_match($regex, $normalized) === 1) {
                return $rule;
            }
        }

        return null;
    }

    public static function flushCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
            Cache::forget('lavero_seo_sitemap_v1');
        } catch (\Throwable) {
        }
    }

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            $model->url_pattern = SeoRedirect::normalizePath((string) $model->url_pattern);
            $model->match_type = $model->match_type ?: self::MATCH_EXACT;
        });

        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }
}
