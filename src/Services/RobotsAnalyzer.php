<?php

namespace LaveroAdmin\Admin\Seo\Services;

use LaveroAdmin\Admin\Seo\Models\SeoRedirect;

class RobotsAnalyzer
{
    /**
     * Supported standard directives in robots.txt.
     */
    private const KNOWN_DIRECTIVES = [
        'user-agent',
        'disallow',
        'allow',
        'sitemap',
        'crawl-delay',
        'host',
        'clean-param',
    ];

    /**
     * Validate robots.txt content and return structured warnings, errors, and extracted sitemaps.
     *
     * @return array{
     *     errors: array<int, string>,
     *     warnings: array<int, string>,
     *     sitemaps: array<int, string>,
     *     directives_count: int,
     *     blocks_all: bool
     * }
     */
    public static function analyze(string $content): array
    {
        $errors = [];
        $warnings = [];
        $sitemaps = [];
        $directivesCount = 0;
        $blocksAll = false;
        $currentAgents = [];
        $seenUserAgent = false;

        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];

        foreach ($lines as $idx => $rawLine) {
            $lineNumber = $idx + 1;
            $line = trim((string) preg_replace('/#.*$/', '', $rawLine));
            if ($line === '') {
                continue;
            }

            if (!str_contains($line, ':')) {
                $errors[] = trans('lavero-admin-seo::seo.robots_line_invalid', ['line' => $lineNumber]);
                continue;
            }

            [$directiveRaw, $valueRaw] = explode(':', $line, 2);
            $directive = strtolower(trim($directiveRaw));
            $value = trim($valueRaw);
            $directivesCount++;

            if (!in_array($directive, self::KNOWN_DIRECTIVES, true)) {
                $warnings[] = trans('lavero-admin-seo::seo.robots_unknown_directive', [
                    'line'      => $lineNumber,
                    'directive' => trim($directiveRaw),
                ]);
                continue;
            }

            if ($directive === 'user-agent') {
                if ($value === '') {
                    $errors[] = trans('lavero-admin-seo::seo.robots_empty_user_agent', ['line' => $lineNumber]);
                } else {
                    $currentAgents[] = strtolower($value);
                    $seenUserAgent = true;
                }
                continue;
            }

            if ($directive === 'sitemap') {
                if (!preg_match('#^https?://#i', $value)) {
                    $warnings[] = trans('lavero-admin-seo::seo.robots_sitemap_absolute', ['line' => $lineNumber]);
                }
                if ($value !== '') {
                    $sitemaps[] = $value;
                }
                continue;
            }

            if (in_array($directive, ['disallow', 'allow', 'crawl-delay'], true) && !$seenUserAgent) {
                $errors[] = trans('lavero-admin-seo::seo.robots_rule_before_agent', ['line' => $lineNumber]);
            }

            if ($directive === 'disallow' && $value === '/' && in_array('*', $currentAgents, true)) {
                $blocksAll = true;
            }

            if ($directive === 'crawl-delay' && (!is_numeric($value) || (float) $value < 0)) {
                $warnings[] = trans('lavero-admin-seo::seo.robots_invalid_crawl_delay', ['line' => $lineNumber]);
            }
        }

        if ($blocksAll) {
            $warnings[] = trans('lavero-admin-seo::seo.robots_warning_disallow_all');
        }

        if (empty($sitemaps) && $directivesCount > 0) {
            $warnings[] = trans('lavero-admin-seo::seo.robots_warning_no_sitemap');
        }

        return [
            'errors'           => array_values(array_unique($errors)),
            'warnings'         => array_values(array_unique($warnings)),
            'sitemaps'         => array_values(array_unique($sitemaps)),
            'directives_count' => $directivesCount,
            'blocks_all'       => $blocksAll,
        ];
    }

    /**
     * Evaluate longest-matching Allow/Disallow rule for a given path and user-agent.
     */
    public static function isPathAllowed(string $content, string $path, string $userAgent = '*'): bool
    {
        $normalized = SeoRedirect::normalizePath($path);
        $targetAgent = strtolower(trim($userAgent) ?: '*');

        $blocks = static::parseAgentBlocks($content);
        $rules = $blocks[$targetAgent] ?? $blocks['*'] ?? [];

        if (empty($rules)) {
            return true;
        }

        $bestMatchLength = -1;
        $bestAllowed = true;

        foreach ($rules as $rule) {
            $pattern = $rule['path'];
            if ($pattern === '') {
                continue;
            }

            if (!static::matchesRobotsPattern($normalized, $pattern)) {
                continue;
            }

            $len = strlen($pattern);
            // When Allow and Disallow have equal length, standard crawlers prefer Allow.
            if ($len > $bestMatchLength || ($len === $bestMatchLength && $rule['allow'])) {
                $bestMatchLength = $len;
                $bestAllowed = $rule['allow'];
            }
        }

        return $bestAllowed;
    }

    /**
     * @return array<string, array<int, array{allow: bool, path: string}>>
     */
    protected static function parseAgentBlocks(string $content): array
    {
        $blocks = [];
        $activeAgents = [];
        $collectingAgents = true;

        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        foreach ($lines as $rawLine) {
            $line = trim((string) preg_replace('/#.*$/', '', $rawLine));
            if ($line === '' || !str_contains($line, ':')) {
                continue;
            }

            [$directiveRaw, $valueRaw] = explode(':', $line, 2);
            $directive = strtolower(trim($directiveRaw));
            $value = trim($valueRaw);

            if ($directive === 'user-agent') {
                if (!$collectingAgents) {
                    $activeAgents = [];
                    $collectingAgents = true;
                }
                if ($value !== '') {
                    $agent = strtolower($value);
                    $activeAgents[] = $agent;
                    $blocks[$agent] ??= [];
                }
                continue;
            }

            if ($directive === 'allow' || $directive === 'disallow') {
                $collectingAgents = false;
                foreach ($activeAgents as $agent) {
                    $blocks[$agent][] = [
                        'allow' => $directive === 'allow',
                        'path'  => $value,
                    ];
                }
            }
        }

        return $blocks;
    }

    protected static function matchesRobotsPattern(string $path, string $pattern): bool
    {
        $endAnchored = str_ends_with($pattern, '$');
        $clean = $endAnchored ? substr($pattern, 0, -1) : $pattern;

        $quoted = preg_quote($clean, '~');
        $regex = str_replace('\*', '.*', $quoted);
        $regex = '~^' . $regex . ($endAnchored ? '$' : '') . '~';

        return @preg_match($regex, $path) === 1;
    }
}
