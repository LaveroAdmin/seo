<?php

namespace LaveroAdmin\Admin\Seo\Traits;

use Illuminate\Database\Eloquent\Relations\MorphOne;
use LaveroAdmin\Admin\Seo\Models\SeoModelMeta;
use LaveroAdmin\Admin\Seo\Services\SitemapBuilder;

trait HasSeo
{
    public static function bootHasSeo(): void
    {
        static::saved(static function (): void {
            SitemapBuilder::flushCache();
        });

        static::deleted(static function ($model): void {
            SeoModelMeta::deleteForModel($model);
            SitemapBuilder::flushCache();
        });
    }

    public function seoMeta(): MorphOne
    {
        return $this->morphOne(SeoModelMeta::class, 'seoable');
    }

    /**
     * Save or update SEO metadata for this model in the separate seo_model_meta table.
     *
     * @param array<string, mixed> $data
     */
    public function saveSeoMeta(array $data): SeoModelMeta
    {
        return SeoModelMeta::saveForModel($this, $data);
    }

    /**
     * Read any core or custom extra SEO field value for this model.
     */
    public function getSeoField(string $key, mixed $default = null): mixed
    {
        $meta = $this->relationLoaded('seoMeta') ? $this->getRelation('seoMeta') : $this->seoMeta;
        if ($meta instanceof SeoModelMeta) {
            if (in_array($key, SeoModelMeta::CORE_FIELDS, true) && $meta->{$key} !== null && $meta->{$key} !== '') {
                return $meta->{$key};
            }
            $extra = (array) ($meta->extra ?? []);
            if (array_key_exists($key, $extra) && $extra[$key] !== null && $extra[$key] !== '') {
                return $extra[$key];
            }
        }

        return $default;
    }

    /**
     * Collect structured SEO data: polymorphic seo_model_meta first, falling back to model attributes.
     *
     * @return array<string, mixed>
     */
    public function getSeoData(): array
    {
        $meta = $this->relationLoaded('seoMeta') ? $this->getRelation('seoMeta') : SeoModelMeta::forModel($this);

        $fallback = [
            'title'         => $this->seo_title ?? $this->meta_title ?? $this->title ?? $this->name ?? null,
            'description'   => $this->seo_description ?? $this->meta_description ?? $this->excerpt ?? null,
            'keywords'      => $this->seo_keywords ?? $this->meta_keywords ?? null,
            'robots'        => $this->seo_robots ?? $this->robots ?? null,
            'canonical_url' => $this->canonical_url ?? null,
            'og_image'      => $this->og_image ?? $this->featured_image ?? $this->image ?? $this->cover ?? null,
            'og_type'       => $this->og_type ?? 'article',
        ];

        if (!$meta instanceof SeoModelMeta) {
            return array_filter($fallback, static fn ($value) => $value !== null && $value !== '');
        }

        $merged = [
            'title'               => $meta->title ?: ($fallback['title'] ?? null),
            'raw_title'           => (bool) ($meta->raw_title ?? false),
            'description'         => $meta->description ?: ($fallback['description'] ?? null),
            'keywords'            => $meta->keywords ?: ($fallback['keywords'] ?? null),
            'robots'              => $meta->robots ?: ($fallback['robots'] ?? null),
            'canonical_url'       => $meta->canonical_url ?: ($fallback['canonical_url'] ?? null),
            'og_title'            => $meta->og_title ?: null,
            'og_description'      => $meta->og_description ?: null,
            'og_image'            => $meta->og_image ?: ($fallback['og_image'] ?? null),
            'og_type'             => $meta->og_type ?: ($fallback['og_type'] ?? null),
            'twitter_card'        => $meta->twitter_card ?: null,
            'twitter_title'       => $meta->twitter_title ?: null,
            'twitter_description' => $meta->twitter_description ?: null,
            'schema'              => $meta->schema_json ?: null,
            'extra'               => is_array($meta->extra) ? $meta->extra : [],
        ];

        return array_filter($merged, static fn ($value) => $value !== null && $value !== '' && $value !== []);
    }
}
