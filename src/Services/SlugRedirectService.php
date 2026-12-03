<?php

namespace LaveroAdmin\Admin\Seo\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LaveroAdmin\Admin\Seo\Models\SeoRedirect;
use LaveroAdmin\Admin\Seo\Models\SeoSetting;

class SlugRedirectService
{
    public const SETTING_KEY = 'auto_slug_redirects';

    /**
     * @var array<class-string<Model>, array{pattern: string, label?: string}>
     */
    protected static array $trackedModels = [];

    /**
     * Register models for automatic 301 redirects when their slug changes.
     *
     * Example:
     * SlugRedirectService::registerModels([
     *     Post::class => ['pattern' => '/blog/%s', 'label' => 'Post'],
     * ]);
     *
     * @param array<class-string<Model>, string|array{pattern: string, label?: string}> $models
     */
    public static function registerModels(array $models): void
    {
        foreach ($models as $class => $meta) {
            if (is_string($meta)) {
                static::$trackedModels[$class] = ['pattern' => $meta];
            } elseif (is_array($meta) && !empty($meta['pattern'])) {
                static::$trackedModels[$class] = [
                    'pattern' => (string) $meta['pattern'],
                    'label'   => isset($meta['label']) ? (string) $meta['label'] : null,
                ];
            }
        }
    }

    /**
     * @return array<class-string<Model>, array{pattern: string, label?: string}>
     */
    public static function getTrackedModels(): array
    {
        $configured = (array) config('admin.extensions.seo.slug_redirects.models', []);
        $result = [];

        foreach ($configured as $class => $meta) {
            if (is_string($meta)) {
                $result[$class] = ['pattern' => $meta];
            } elseif (is_array($meta) && !empty($meta['pattern'])) {
                $result[$class] = [
                    'pattern' => (string) $meta['pattern'],
                    'label'   => isset($meta['label']) ? (string) $meta['label'] : null,
                ];
            }
        }

        return array_merge($result, static::$trackedModels);
    }

    public static function isEnabled(): bool
    {
        return SeoSetting::getBool(self::SETTING_KEY, true);
    }

    public static function setEnabled(bool $enabled): void
    {
        SeoSetting::setMany([self::SETTING_KEY => $enabled ? '1' : '0']);
    }

    public static function pathFor(Model $model, string $slug): ?string
    {
        $cleanSlug = trim($slug, " \t\n\r\0\x0B/");
        if ($cleanSlug === '') {
            return null;
        }

        if (method_exists($model, 'getSeoPublicPath')) {
            $custom = $model->getSeoPublicPath($cleanSlug);

            return is_string($custom) && $custom !== '' ? SeoRedirect::normalizePath($custom) : null;
        }

        $meta = static::getTrackedModels()[$model::class] ?? null;
        if ($meta === null) {
            return null;
        }

        return SeoRedirect::normalizePath(sprintf($meta['pattern'], $cleanSlug));
    }

    public static function handleSlugChange(Model $model, string $oldSlug, string $newSlug): ?SeoRedirect
    {
        if (!static::isEnabled()) {
            return null;
        }

        $redirectModel = new SeoRedirect();
        $conn = $redirectModel->getConnectionName();
        if (!Schema::connection($conn)->hasTable($redirectModel->getTable())) {
            return null;
        }

        $oldPath = static::pathFor($model, $oldSlug);
        $newPath = static::pathFor($model, $newSlug);

        if ($oldPath === null || $newPath === null || $oldPath === $newPath) {
            return null;
        }

        $meta = static::getTrackedModels()[$model::class] ?? [];
        $label = $meta['label'] ?? class_basename($model);

        return DB::connection($conn)->transaction(static function () use ($model, $label, $oldPath, $newPath): ?SeoRedirect {
            // Remove redirect from newPath to avoid reverse loop A -> B -> A.
            SeoRedirect::where('source_path', $newPath)
                ->get()
                ->each
                ->delete();

            // Update existing redirects pointing to oldPath to avoid chains X -> A -> B.
            foreach (SeoRedirect::where('match_type', SeoRedirect::MATCH_EXACT)->get() as $redirect) {
                $targetPath = static::extractLocalPath((string) $redirect->target_url);
                if ($targetPath !== $oldPath) {
                    continue;
                }

                $updatedTarget = static::replaceLocalPath((string) $redirect->target_url, $newPath);
                if ($redirect->source_path === $newPath || SeoRedirect::wouldCreateLoop((string) $redirect->source_path, $updatedTarget, SeoRedirect::MATCH_EXACT, (int) $redirect->id)) {
                    continue;
                }

                $redirect->update(['target_url' => $updatedTarget]);
            }

            $existing = SeoRedirect::where('source_path', $oldPath)->first();
            $ignoreId = $existing ? (int) $existing->id : null;

            if (SeoRedirect::wouldCreateLoop($oldPath, $newPath, SeoRedirect::MATCH_EXACT, $ignoreId)) {
                return null;
            }

            $note = "Auto-redirect ({$label} #{$model->getKey()})";

            if ($existing !== null) {
                $existing->update([
                    'match_type'  => SeoRedirect::MATCH_EXACT,
                    'target_url'  => $newPath,
                    'status_code' => 301,
                    'is_active'   => true,
                    'note'        => $note,
                ]);

                return $existing;
            }

            return SeoRedirect::create([
                'source_path'    => $oldPath,
                'match_type'     => SeoRedirect::MATCH_EXACT,
                'target_url'     => $newPath,
                'status_code'    => 301,
                'preserve_query' => true,
                'is_active'      => true,
                'note'           => $note,
            ]);
        });
    }

    protected static function extractLocalPath(string $targetUrl): ?string
    {
        $trimmed = trim($targetUrl);
        if ($trimmed === '') {
            return null;
        }

        $parsed = parse_url($trimmed);
        if (!is_array($parsed)) {
            return null;
        }

        if (!empty($parsed['host']) && !SeoRedirect::isLocalHost((string) $parsed['host'])) {
            return null;
        }

        return SeoRedirect::normalizePath((string) ($parsed['path'] ?? '/'));
    }

    protected static function replaceLocalPath(string $originalTarget, string $newPath): string
    {
        $parsed = parse_url(trim($originalTarget));
        if (!is_array($parsed)) {
            return $newPath;
        }

        $prefix = '';
        if (!empty($parsed['scheme']) && !empty($parsed['host'])) {
            $prefix = $parsed['scheme'] . '://' . $parsed['host'];
            if (!empty($parsed['port'])) {
                $prefix .= ':' . $parsed['port'];
            }
        }

        $suffix = !empty($parsed['query']) ? '?' . $parsed['query'] : '';
        $fragment = !empty($parsed['fragment']) ? '#' . $parsed['fragment'] : '';

        return $prefix . $newPath . $suffix . $fragment;
    }
}
