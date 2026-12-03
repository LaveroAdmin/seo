<?php

namespace LaveroAdmin\Admin\Seo\Traits;

use Illuminate\Database\Eloquent\Model;
use LaveroAdmin\Admin\Seo\Services\SlugRedirectService;

trait TracksSlugRedirects
{
    public static function bootTracksSlugRedirects(): void
    {
        static::updated(static function (Model $model): void {
            $slugColumn = property_exists($model, 'seoSlugColumn') ? (string) $model->seoSlugColumn : 'slug';
            if (!$model->wasChanged($slugColumn)) {
                return;
            }

            $oldSlug = trim((string) $model->getOriginal($slugColumn));
            $newSlug = trim((string) $model->getAttribute($slugColumn));

            if ($oldSlug === '' || $newSlug === '' || $oldSlug === $newSlug) {
                return;
            }

            SlugRedirectService::handleSlugChange($model, $oldSlug, $newSlug);
        });
    }
}
