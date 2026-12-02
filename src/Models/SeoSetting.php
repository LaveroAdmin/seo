<?php

namespace LaveroAdmin\Admin\Seo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SeoSetting extends Model
{
    public const CACHE_KEY = 'lavero_seo_settings_v1';

    protected $fillable = [
        'key',
        'value',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->setConnection(config('admin.database.connection') ?: config('database.default'));
        $this->setTable(config('admin.extensions.seo.settings_table', 'seo_settings'));
    }

    /**
     * Default global SEO settings map.
     *
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return [
            'site_name'                  => '',
            'title_separator'            => '—',
            'title_template'             => '{title} {separator} {site_name}',
            'default_title'              => '',
            'default_description'        => '',
            'default_keywords'           => '',
            'default_robots'             => 'index, follow',
            'default_og_image'           => '',
            'default_og_type'            => 'website',
            'twitter_card'               => 'summary_large_image',
            'twitter_site'               => '',
            'google_verification'        => '',
            'yandex_verification'        => '',
            'bing_verification'          => '',
            'canonical_base'             => '',
            'auto_canonical'             => '1',
            'auto_inject_meta'           => '0',
            'org_schema_enabled'         => '0',
            'org_name'                   => '',
            'org_url'                    => '',
            'org_logo'                   => '',
            'monitor_404_enabled'        => '1',
            'monitor_404_ignore_assets'  => '1',
            'monitor_404_ignore_paths'   => "/.env\n/.git/*\n/wp-login.php\n/wp-admin/*\n/xmlrpc.php",
            'sitemap_enabled'            => '1',
            'sitemap_include_home'       => '1',
            'sitemap_include_meta'       => '1',
            'sitemap_exclude_paths'      => '',
        ];
    }

    /**
     * Load all SEO settings merged with defaults and cached indefinitely.
     *
     * @return array<string, string>
     */
    public static function allCached(): array
    {
        $defaults = static::defaults();

        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, function (): array {
                $instance = new static();
                $conn = $instance->getConnectionName();
                if (!Schema::connection($conn)->hasTable($instance->getTable())) {
                    return [];
                }

                return static::query()->pluck('value', 'key')
                    ->map(static fn ($val) => $val === null ? '' : (string) $val)
                    ->all();
            });

            return array_merge($defaults, $stored);
        } catch (\Throwable) {
            return $defaults;
        }
    }

    public static function getValue(string $key, ?string $fallback = null): string
    {
        $all = static::allCached();

        if (isset($all[$key]) && $all[$key] !== '') {
            return $all[$key];
        }

        return $fallback ?? ($all[$key] ?? '');
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $all = static::allCached();
        if (!array_key_exists($key, $all)) {
            return $default;
        }

        return in_array(strtolower(trim((string) $all[$key])), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * Persist multiple settings atomically and flush related caches.
     *
     * @param array<string, mixed> $values
     */
    public static function setMany(array $values): void
    {
        $allowed = array_keys(static::defaults());

        foreach ($values as $key => $val) {
            if (!in_array((string) $key, $allowed, true)) {
                continue;
            }

            static::updateOrCreate(
                ['key' => (string) $key],
                ['value' => is_bool($val) ? ($val ? '1' : '0') : (string) ($val ?? '')]
            );
        }

        static::flushCache();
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
        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }
}
