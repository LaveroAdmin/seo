<?php

namespace LaveroAdmin\Admin\Seo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SeoSitemapUrl extends Model
{
    protected $fillable = [
        'path',
        'changefreq',
        'priority',
        'lastmod',
        'is_active',
    ];

    protected $casts = [
        'priority'  => 'float',
        'lastmod'   => 'datetime',
        'is_active' => 'boolean',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->setConnection(config('admin.database.connection') ?: config('database.default'));
        $this->setTable(config('admin.extensions.seo.sitemap_table', 'seo_sitemap_urls'));
    }

    public static function flushCache(): void
    {
        try {
            Cache::forget('lavero_seo_sitemap_v1');
        } catch (\Throwable) {
        }
    }

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            $model->path = SeoRedirect::normalizePath((string) $model->path);
            $priority = (float) ($model->priority ?? 0.5);
            $model->priority = max(0.0, min(1.0, round($priority, 1)));
        });

        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }
}
