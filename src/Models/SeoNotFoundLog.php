<?php

namespace LaveroAdmin\Admin\Seo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SeoNotFoundLog extends Model
{
    protected $fillable = [
        'path',
        'path_hash',
        'full_url',
        'referer',
        'user_agent',
        'hits',
        'last_seen_at',
        'is_resolved',
        'redirect_id',
    ];

    protected $casts = [
        'hits'         => 'integer',
        'last_seen_at' => 'datetime',
        'is_resolved'  => 'boolean',
        'redirect_id'  => 'integer',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->setConnection(config('admin.database.connection') ?: config('database.default'));
        $this->setTable(config('admin.extensions.seo.not_found_table', 'seo_404_logs'));
    }

    /**
     * Check whether a 404 path should be skipped based on asset extensions and ignore list.
     */
    public static function shouldIgnorePath(string $path): bool
    {
        $normalized = SeoRedirect::normalizePath($path);

        if (SeoSetting::getBool('monitor_404_ignore_assets', true)) {
            $ext = strtolower((string) pathinfo($normalized, PATHINFO_EXTENSION));
            $ignoredExt = [
                'css', 'js', 'map', 'ico', 'png', 'jpg', 'jpeg', 'gif',
                'webp', 'avif', 'svg', 'woff', 'woff2', 'ttf', 'eot', 'otf',
            ];
            if ($ext !== '' && in_array($ext, $ignoredExt, true)) {
                return true;
            }
        }

        $ignoreRaw = SeoSetting::getValue('monitor_404_ignore_paths', '');
        if ($ignoreRaw !== '') {
            $lines = preg_split('/\r\n|\r|\n/', $ignoreRaw) ?: [];
            foreach ($lines as $line) {
                $pattern = trim($line);
                if ($pattern === '') {
                    continue;
                }
                if (str_contains($pattern, '*')) {
                    if (@preg_match(SeoRedirect::wildcardToRegex($pattern), $normalized) === 1) {
                        return true;
                    }
                } elseif (SeoRedirect::normalizePath($pattern) === $normalized) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Deduplicate and record a 404 occurrence for the normalized path.
     */
    public static function recordHit(string $path, ?string $fullUrl = null, ?string $referer = null, ?string $userAgent = null): void
    {
        if (!SeoSetting::getBool('monitor_404_enabled', true)) {
            return;
        }

        $normalized = SeoRedirect::normalizePath($path);
        if (static::shouldIgnorePath($normalized)) {
            return;
        }

        try {
            $instance = new static();
            $conn = $instance->getConnectionName();
            if (!Schema::connection($conn)->hasTable($instance->getTable())) {
                return;
            }

            $hash = sha1($normalized);
            $truncatedPath = mb_substr($normalized, 0, 500);
            $truncatedUrl = $fullUrl !== null ? mb_substr($fullUrl, 0, 1000) : null;
            $truncatedReferer = $referer !== null ? mb_substr($referer, 0, 1000) : null;
            $truncatedUa = $userAgent !== null ? mb_substr($userAgent, 0, 500) : null;
            $now = now();

            $updated = static::where('path_hash', $hash)->update([
                'hits'         => DB::raw('hits + 1'),
                'full_url'     => $truncatedUrl,
                'referer'      => $truncatedReferer ?: DB::raw('referer'),
                'user_agent'   => $truncatedUa ?: DB::raw('user_agent'),
                'last_seen_at' => $now,
                'updated_at'   => $now,
            ]);

            if ($updated === 0) {
                static::create([
                    'path'         => $truncatedPath,
                    'path_hash'    => $hash,
                    'full_url'     => $truncatedUrl,
                    'referer'      => $truncatedReferer,
                    'user_agent'   => $truncatedUa,
                    'hits'         => 1,
                    'last_seen_at' => $now,
                    'is_resolved'  => false,
                ]);
            }
        } catch (\Throwable) {
        }
    }

    /**
     * Mark matching 404 log entry as resolved when an active redirect is created for that path.
     */
    public static function markResolvedByPath(string $path, int $redirectId): void
    {
        try {
            $instance = new static();
            $conn = $instance->getConnectionName();
            if (!Schema::connection($conn)->hasTable($instance->getTable())) {
                return;
            }

            $hash = sha1(SeoRedirect::normalizePath($path));
            static::where('path_hash', $hash)->update([
                'is_resolved' => true,
                'redirect_id' => $redirectId,
            ]);
        } catch (\Throwable) {
        }
    }
}
