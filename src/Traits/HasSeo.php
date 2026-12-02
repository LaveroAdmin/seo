<?php

namespace LaveroAdmin\Admin\Seo\Traits;

trait HasSeo
{
    /**
     * Override in Eloquent models to provide structured SEO attributes to seo()->forModel($model).
     *
     * Supported keys: title, description, keywords, robots, canonical_url,
     * og_title, og_description, og_image, og_type, schema.
     *
     * @return array<string, mixed>
     */
    public function getSeoData(): array
    {
        return array_filter([
            'title'          => $this->seo_title ?? $this->meta_title ?? $this->title ?? $this->name ?? null,
            'description'    => $this->seo_description ?? $this->meta_description ?? $this->excerpt ?? null,
            'keywords'       => $this->seo_keywords ?? $this->meta_keywords ?? null,
            'robots'         => $this->seo_robots ?? null,
            'canonical_url'  => $this->canonical_url ?? null,
            'og_image'       => $this->og_image ?? $this->image ?? $this->cover ?? null,
            'og_type'        => $this->og_type ?? 'article',
        ], static fn ($value) => $value !== null && $value !== '');
    }
}
