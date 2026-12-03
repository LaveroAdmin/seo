<?php

namespace LaveroAdmin\Admin\Seo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Schema;
use LaveroAdmin\Admin\Seo\Services\SitemapBuilder;

class SeoModelMeta extends Model
{
    public const CORE_FIELDS = [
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
        'sitemap_include',
        'sitemap_priority',
        'sitemap_changefreq',
    ];

    protected $fillable = [
        'seoable_type',
        'seoable_id',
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
        'sitemap_include',
        'sitemap_priority',
        'sitemap_changefreq',
        'extra',
    ];

    protected $casts = [
        'raw_title'        => 'boolean',
        'sitemap_include'  => 'boolean',
        'sitemap_priority' => 'float',
        'extra'            => 'array',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->setConnection(config('admin.database.connection') ?: config('database.default'));
        $this->setTable(config('admin.extensions.seo.model_meta_table', 'seo_model_meta'));
    }

    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Find SEO metadata linked to a given Eloquent model instance.
     */
    public static function forModel(Model $model): ?self
    {
        if (!$model->exists) {
            return null;
        }

        try {
            $instance = new static();
            $conn = $instance->getConnectionName();
            if (!Schema::connection($conn)->hasTable($instance->getTable())) {
                return null;
            }

            return static::where('seoable_type', $model->getMorphClass())
                ->where('seoable_id', (string) $model->getKey())
                ->first();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Persist core and dynamic extra SEO fields for any Eloquent model without altering its table.
     *
     * @param array<string, mixed> $input
     */
    public static function saveForModel(Model $model, array $input): self
    {
        $attributes = [];

        foreach (self::CORE_FIELDS as $field) {
            if ($field === 'raw_title') {
                $attributes[$field] = !empty($input[$field]) && $input[$field] !== '0';
                continue;
            }
            if ($field === 'sitemap_include') {
                $attributes[$field] = !empty($input[$field]) && $input[$field] !== '0';
                continue;
            }
            if ($field === 'sitemap_priority') {
                $val = isset($input[$field]) && $input[$field] !== '' ? (float) $input[$field] : 0.7;
                $attributes[$field] = max(0.0, min(1.0, round($val, 1)));
                continue;
            }
            if ($field === 'sitemap_changefreq') {
                $val = trim((string) ($input[$field] ?? 'weekly'));
                $attributes[$field] = $val !== '' ? $val : 'weekly';
                continue;
            }

            $val = isset($input[$field]) ? trim((string) $input[$field]) : null;
            $attributes[$field] = $val !== '' ? $val : null;
        }

        $extraInput = isset($input['extra']) && is_array($input['extra']) ? $input['extra'] : [];
        $extraClean = [];
        foreach ($extraInput as $key => $val) {
            $cleanKey = SeoField::sanitizeKey((string) $key);
            if ($cleanKey === '') {
                continue;
            }
            if (is_bool($val)) {
                $extraClean[$cleanKey] = $val;
            } elseif (is_array($val)) {
                $extraClean[$cleanKey] = $val;
            } else {
                $str = trim((string) $val);
                if ($str !== '') {
                    $extraClean[$cleanKey] = $str;
                }
            }
        }
        $attributes['extra'] = !empty($extraClean) ? $extraClean : null;

        return static::updateOrCreate(
            [
                'seoable_type' => $model->getMorphClass(),
                'seoable_id'   => (string) $model->getKey(),
            ],
            $attributes
        );
    }

    public static function deleteForModel(Model $model): void
    {
        try {
            $instance = new static();
            $conn = $instance->getConnectionName();
            if (!Schema::connection($conn)->hasTable($instance->getTable())) {
                return;
            }

            static::where('seoable_type', $model->getMorphClass())
                ->where('seoable_id', (string) $model->getKey())
                ->delete();

            SitemapBuilder::flushCache();
        } catch (\Throwable) {
        }
    }

    protected static function booted(): void
    {
        $flush = static function (): void {
            SitemapBuilder::flushCache();
        };

        static::saved($flush);
        static::deleted($flush);
    }
}
