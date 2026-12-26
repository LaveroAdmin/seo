<?php

namespace LaveroAdmin\Admin\Seo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SeoRedirect extends Model
{
    public const CACHE_KEY = 'lavero_seo_redirects_v2';

    public const MATCH_EXACT = 'exact';
    public const MATCH_WILDCARD = 'wildcard';
    public const MATCH_REGEX = 'regex';

    protected $fillable = [
        'source_path',
        'target_url',
        'match_type',
        'status_code',
        'preserve_query',
        'is_active',
        'hits',
        'last_hit_at',
        'note',
    ];

    protected $casts = [
        'status_code'    => 'integer',
        'preserve_query' => 'boolean',
        'is_active'      => 'boolean',
        'hits'           => 'integer',
        'last_hit_at'    => 'datetime',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->setConnection(config('admin.database.connection') ?: config('database.default'));
        $this->setTable(config('admin.extensions.seo.redirects_table', 'seo_redirects'));
    }

    /**
     * Normalize path for exact and wildcard matching rules.
     */
    public static function normalizePath(string $path, string $matchType = self::MATCH_EXACT): string
    {
        $trimmed = trim($path);
        if ($matchType === self::MATCH_REGEX) {
            return $trimmed;
        }

        $parsed = parse_url($trimmed, PHP_URL_PATH);
        $raw = $parsed !== null && $parsed !== false ? $parsed : $trimmed;
        $decoded = rawurldecode((string) $raw);
        $clean = '/' . ltrim($decoded, '/');

        return $clean !== '/' ? rtrim($clean, '/') : '/';
    }

    /**
     * Validate a raw regex pattern for redirect matching.
     */
    public static function isValidRegex(string $pattern): bool
    {
        $trimmed = trim($pattern);
        if ($trimmed === '') {
            return false;
        }

        $wrapped = static::wrapRegex($trimmed);

        return @preg_match($wrapped, '') !== false;
    }

    /**
     * Wrap regex without delimiters into a delimiter-safe pattern.
     */
    public static function wrapRegex(string $pattern): string
    {
        $trimmed = trim($pattern);
        if (strlen($trimmed) >= 2 && in_array($trimmed[0], ['~', '#', '/'], true) && str_ends_with($trimmed, $trimmed[0])) {
            return $trimmed;
        }

        return '~' . str_replace('~', '\~', $trimmed) . '~u';
    }

    /**
     * Convert a wildcard path like /blog/* into a regex capturing each asterisk segment.
     */
    public static function wildcardToRegex(string $pattern): string
    {
        $normalized = static::normalizePath($pattern, self::MATCH_WILDCARD);
        $quoted = preg_quote($normalized, '~');
        $regexBody = str_replace('\*', '(.*)', $quoted);

        return '~^' . $regexBody . '$~u';
    }

    /**
     * Load cached exact map and ordered pattern rules.
     *
     * @return array{exact: array<string, array>, patterns: array<int, array>}
     */
    public static function getCachedRules(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, function (): array {
                $instance = new static();
                $conn = $instance->getConnectionName();
                $table = $instance->getTable();
                if (!Schema::connection($conn)->hasTable($table)) {
                    return ['exact' => [], 'patterns' => []];
                }

                $hasMatchType = Schema::connection($conn)->hasColumn($table, 'match_type');
                $hasPreserveQuery = Schema::connection($conn)->hasColumn($table, 'preserve_query');

                $columns = ['id', 'source_path', 'target_url', 'status_code'];
                if ($hasMatchType) {
                    $columns[] = 'match_type';
                }
                if ($hasPreserveQuery) {
                    $columns[] = 'preserve_query';
                }

                $exact = [];
                $patterns = [];

                foreach (static::where('is_active', true)->orderBy('id')->get($columns) as $row) {
                    $matchType = $hasMatchType ? (string) ($row->match_type ?: self::MATCH_EXACT) : self::MATCH_EXACT;
                    $entry = [
                        'id'             => (int) $row->id,
                        'source_path'    => static::normalizePath((string) $row->source_path, $matchType),
                        'target_url'     => $row->target_url,
                        'match_type'     => $matchType,
                        'status_code'    => (int) $row->status_code,
                        'preserve_query' => $hasPreserveQuery ? (bool) $row->preserve_query : true,
                    ];

                    if ($matchType === self::MATCH_EXACT) {
                        $exact[$entry['source_path']] = $entry;
                    } else {
                        $patterns[] = $entry;
                    }
                }

                return ['exact' => $exact, 'patterns' => $patterns];
            });
        } catch (\Throwable) {
            return ['exact' => [], 'patterns' => []];
        }
    }

    /**
     * Backward-compatible flat exact map accessor.
     */
    public static function getCachedMap(): array
    {
        return static::getCachedRules()['exact'] ?? [];
    }

    /**
     * Match an incoming request path against active exact and pattern rules.
     *
     * @return array{rule: array, matches: array<int, string>}|null
     */
    public static function matchRequestPath(string $requestPath): ?array
    {
        $rules = static::getCachedRules();
        $normalized = static::normalizePath($requestPath, self::MATCH_EXACT);

        if (isset($rules['exact'][$normalized])) {
            return [
                'rule'    => $rules['exact'][$normalized],
                'matches' => [],
            ];
        }

        foreach ($rules['patterns'] as $rule) {
            $pattern = $rule['match_type'] === self::MATCH_REGEX
                ? static::wrapRegex((string) $rule['source_path'])
                : static::wildcardToRegex((string) $rule['source_path']);

            $matches = [];
            if (@preg_match($pattern, $normalized, $matches) === 1) {
                return [
                    'rule'    => $rule,
                    'matches' => $matches,
                ];
            }
        }

        return null;
    }

    /**
     * Build the final redirect URL applying pattern backreferences and optional query string preservation.
     */
    public static function buildTargetUrl(array $rule, array $matches = [], ?string $queryString = null): string
    {
        $target = trim((string) ($rule['target_url'] ?? '/'));
        if ($target === '') {
            $target = '/';
        }

        if (count($matches) > 1) {
            foreach ($matches as $idx => $value) {
                if ($idx === 0) {
                    continue;
                }
                $target = str_replace('$' . $idx, (string) $value, $target);
            }
        }

        if (!empty($rule['preserve_query']) && $queryString !== null && $queryString !== '') {
            $separator = str_contains($target, '?') ? '&' : '?';
            $target .= $separator . $queryString;
        }

        return $target;
    }

    /**
     * Detect self-redirects or redirect loops across active exact rules.
     */
    public static function wouldCreateLoop(
        string $sourcePath,
        ?string $targetUrl,
        string $matchType = self::MATCH_EXACT,
        ?int $ignoreId = null
    ): bool {
        if ($targetUrl === null || trim($targetUrl) === '') {
            return false;
        }

        $parsed = parse_url(trim($targetUrl));
        if (!is_array($parsed)) {
            return false;
        }

        if (!empty($parsed['host']) && !static::isLocalHost($parsed['host'])) {
            return false;
        }

        $nextPath = static::normalizePath((string) ($parsed['path'] ?? '/'), self::MATCH_EXACT);

        if ($matchType === self::MATCH_WILDCARD) {
            $regex = static::wildcardToRegex(static::normalizePath($sourcePath, self::MATCH_WILDCARD));

            return @preg_match($regex, $nextPath) === 1;
        }

        if ($matchType === self::MATCH_REGEX) {
            $pattern = trim($sourcePath);
            $wrapped = static::wrapRegex($pattern);
            $sample = substr($nextPath, 0, 2048);

            return static::isValidRegex($pattern) && @preg_match($wrapped, $sample) === 1;
        }

        $normalizedSource = static::normalizePath($sourcePath, self::MATCH_EXACT);
        if ($nextPath === $normalizedSource) {
            return true;
        }

        $rules = static::getCachedRules()['exact'] ?? [];
        $visited = [$normalizedSource => true];

        for ($depth = 0; $depth < 10; $depth++) {
            if (isset($visited[$nextPath])) {
                return true;
            }
            $visited[$nextPath] = true;

            if (!isset($rules[$nextPath])) {
                return false;
            }

            $rule = $rules[$nextPath];
            if ($ignoreId !== null && (int) ($rule['id'] ?? 0) === $ignoreId) {
                return false;
            }
            if ((int) ($rule['status_code'] ?? 301) === 410 || empty($rule['target_url'])) {
                return false;
            }

            $hopParsed = parse_url((string) $rule['target_url']);
            if (!is_array($hopParsed) || (!empty($hopParsed['host']) && !static::isLocalHost((string) $hopParsed['host']))) {
                return false;
            }

            $nextPath = static::normalizePath((string) ($hopParsed['path'] ?? '/'), self::MATCH_EXACT);
        }

        return false;
    }

    public static function isLocalHost(string $host): bool
    {
        $host = strtolower(trim($host));
        if ($host === '') {
            return true;
        }

        $candidates = [];
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (is_string($appHost) && $appHost !== '') {
            $candidates[] = strtolower($appHost);
        }

        if (app()->bound('request')) {
            try {
                $reqHost = request()->getHost();
                if (is_string($reqHost) && $reqHost !== '') {
                    $candidates[] = strtolower($reqHost);
                }
            } catch (\Throwable) {
            }
        }

        $canonicalHost = parse_url((string) SeoSetting::getValue('canonical_base', ''), PHP_URL_HOST);
        if (is_string($canonicalHost) && $canonicalHost !== '') {
            $candidates[] = strtolower($canonicalHost);
        }

        return in_array($host, array_unique($candidates), true);
    }

    public static function flushCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
            Cache::forget('lavero_seo_redirects_all');
            Cache::forget('lavero_seo_sitemap_v1');
        } catch (\Throwable) {
        }
    }

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            $matchType = (string) ($model->match_type ?: self::MATCH_EXACT);
            $model->match_type = $matchType;
            $model->source_path = static::normalizePath((string) $model->source_path, $matchType);
        });

        static::saved(function (self $model) {
            static::flushCache();
            if ($model->match_type === self::MATCH_EXACT && $model->is_active) {
                SeoNotFoundLog::markResolvedByPath((string) $model->source_path, (int) $model->id);
            }
        });

        static::deleted(fn () => static::flushCache());
    }
}
