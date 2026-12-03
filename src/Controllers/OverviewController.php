<?php

namespace LaveroAdmin\Admin\Seo\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Schema;
use LaveroAdmin\Admin\Facades\Admin;
use LaveroAdmin\Admin\Layout\Content;
use LaveroAdmin\Admin\Seo\Models\SeoMeta;
use LaveroAdmin\Admin\Seo\Models\SeoModelMeta;
use LaveroAdmin\Admin\Seo\Models\SeoNotFoundLog;
use LaveroAdmin\Admin\Seo\Models\SeoRedirect;
use LaveroAdmin\Admin\Seo\Models\SeoSetting;
use LaveroAdmin\Admin\Seo\Services\RobotsAnalyzer;
use LaveroAdmin\Admin\Seo\Services\SeoManager;
use LaveroAdmin\Admin\Seo\Services\SitemapBuilder;

class OverviewController extends Controller
{
    public function index(Content $content, SitemapBuilder $sitemapBuilder): Content
    {
        return Admin::content(function (Content $content) use ($sitemapBuilder) {
            $content->header(trans('lavero-admin-seo::seo.overview_title'));
            $content->description(trans('lavero-admin-seo::seo.overview_desc'));

            $stats = $this->gatherStats($sitemapBuilder);
            $robotsPath = public_path('robots.txt');
            $robotsExists = is_file($robotsPath);
            $robotsContent = $robotsExists ? (string) @file_get_contents($robotsPath) : '';
            $robotsAnalysis = $robotsExists ? RobotsAnalyzer::analyze($robotsContent) : [
                'errors'           => [],
                'warnings'         => [],
                'sitemaps'         => [],
                'directives_count' => 0,
                'blocks_all'       => false,
            ];

            $settings = SeoSetting::allCached();

            $content->body(view('lavero-admin-seo::overview', [
                'stats'          => $stats,
                'audit'          => $this->gatherAudit(),
                'settings'       => $settings,
                'robotsExists'   => $robotsExists,
                'robotsAnalysis' => $robotsAnalysis,
                'topRedirects'   => $this->getTopRedirects(),
                'top404'         => $this->getTopNotFound(),
            ])->render());
        });
    }

    /**
     * Locally inspect how redirects, meta rules, and robots.txt evaluate a given path.
     */
    public function inspect(Request $request, SeoManager $seo): JsonResponse
    {
        $rawPath = trim((string) $request->input('path', '/'));
        if ($rawPath === '') {
            $rawPath = '/';
        }

        $parsed = parse_url($rawPath);
        $pathOnly = is_array($parsed) && isset($parsed['path']) ? $parsed['path'] : $rawPath;
        $query = is_array($parsed) && isset($parsed['query']) ? $parsed['query'] : null;

        $normalized = SeoRedirect::normalizePath($pathOnly);
        $redirectMatch = SeoRedirect::matchRequestPath($normalized);

        $redirectInfo = null;
        if ($redirectMatch !== null) {
            $rule = $redirectMatch['rule'];
            $status = (int) ($rule['status_code'] ?? 301);
            $redirectInfo = [
                'id'          => $rule['id'],
                'source_path' => $rule['source_path'],
                'match_type'  => $rule['match_type'],
                'status_code' => $status,
                'target_url'  => $status === 410 ? null : SeoRedirect::buildTargetUrl($rule, $redirectMatch['matches'], $query),
            ];
        }

        $seo->reset();
        $meta = $seo->resolve($normalized);
        $renderedHtml = $seo->render($normalized);
        $seo->reset();

        $robotsPath = public_path('robots.txt');
        $robotsAllowed = true;
        $robotsExists = is_file($robotsPath);
        if ($robotsExists) {
            $robotsAllowed = RobotsAnalyzer::isPathAllowed((string) @file_get_contents($robotsPath), $normalized);
        }

        return response()->json([
            'path'          => $normalized,
            'redirect'      => $redirectInfo,
            'meta'          => [
                'matched_rule' => $meta['matched_rule'],
                'matched_type' => $meta['matched_type'],
                'title'        => $meta['title'],
                'description'  => $meta['description'],
                'robots'       => $meta['robots'],
                'canonical'    => $meta['canonical_url'],
            ],
            'rendered_html'  => $renderedHtml,
            'create_redirect_url' => route('seo.redirects.create', ['source_path' => $normalized]),
            'robots_exists'  => $robotsExists,
            'robots_allowed' => $robotsAllowed,
        ]);
    }

    /**
     * @return array<string, int|bool>
     */
    protected function gatherStats(SitemapBuilder $sitemapBuilder): array
    {
        $stats = [
            'redirects_total'  => 0,
            'redirects_active' => 0,
            'redirects_hits'   => 0,
            'meta_active'      => 0,
            'not_found_open'   => 0,
            'sitemap_urls'     => 0,
            'sitemap_enabled'  => SeoSetting::getBool('sitemap_enabled', true),
        ];

        $conn = config('admin.database.connection') ?: config('database.default');

        try {
            $redirectTable = (new SeoRedirect())->getTable();
            if (Schema::connection($conn)->hasTable($redirectTable)) {
                $stats['redirects_total'] = SeoRedirect::count();
                $stats['redirects_active'] = SeoRedirect::where('is_active', true)->count();
                $stats['redirects_hits'] = (int) SeoRedirect::sum('hits');
            }

            $metaTable = (new SeoMeta())->getTable();
            if (Schema::connection($conn)->hasTable($metaTable)) {
                $stats['meta_active'] = SeoMeta::where('is_active', true)->count();
            }

            $nfTable = (new SeoNotFoundLog())->getTable();
            if (Schema::connection($conn)->hasTable($nfTable)) {
                $stats['not_found_open'] = SeoNotFoundLog::where('is_resolved', false)->count();
            }

            $payload = $sitemapBuilder->buildCached();
            $stats['sitemap_urls'] = (int) ($payload['total_urls'] ?? 0);
        } catch (\Throwable) {
        }

        return $stats;
    }

    /**
     * Audit Page Meta and Model Meta records for duplicates, missing fields, and length issues.
     *
     * @return array<string, int>
     */
    protected function gatherAudit(): array
    {
        $audit = [
            'duplicate_titles'       => 0,
            'duplicate_descriptions' => 0,
            'long_titles'            => 0,
            'long_descriptions'      => 0,
            'missing_descriptions'   => 0,
            'noindex_count'          => 0,
        ];

        $conn = config('admin.database.connection') ?: config('database.default');
        $titles = [];
        $descriptions = [];

        $inspectRow = static function (?string $title, ?string $desc, ?string $robots) use (&$audit, &$titles, &$descriptions): void {
            $t = trim((string) ($title ?? ''));
            $d = trim((string) ($desc ?? ''));
            $r = strtolower(trim((string) ($robots ?? '')));

            if ($t !== '') {
                $keyT = mb_strtolower($t);
                $titles[$keyT] = ($titles[$keyT] ?? 0) + 1;
                if (mb_strlen($t) > 65) {
                    $audit['long_titles']++;
                }
            }

            if ($d !== '') {
                $keyD = mb_strtolower($d);
                $descriptions[$keyD] = ($descriptions[$keyD] ?? 0) + 1;
                if (mb_strlen($d) > 165) {
                    $audit['long_descriptions']++;
                }
            } else {
                $audit['missing_descriptions']++;
            }

            if (str_contains($r, 'noindex')) {
                $audit['noindex_count']++;
            }
        };

        try {
            $metaTable = (new SeoMeta())->getTable();
            if (Schema::connection($conn)->hasTable($metaTable)) {
                foreach (SeoMeta::where('is_active', true)->get(['title', 'description', 'robots']) as $row) {
                    $inspectRow($row->title, $row->description, $row->robots);
                }
            }

            $modelMetaTable = (new SeoModelMeta())->getTable();
            if (Schema::connection($conn)->hasTable($modelMetaTable)) {
                foreach (SeoModelMeta::all(['title', 'description', 'robots']) as $row) {
                    $inspectRow($row->title, $row->description, $row->robots);
                }
            }
        } catch (\Throwable) {
        }

        foreach ($titles as $cnt) {
            if ($cnt > 1) {
                $audit['duplicate_titles'] += ($cnt - 1);
            }
        }
        foreach ($descriptions as $cnt) {
            if ($cnt > 1) {
                $audit['duplicate_descriptions'] += ($cnt - 1);
            }
        }

        return $audit;
    }

    protected function getTopRedirects()
    {
        try {
            $conn = config('admin.database.connection') ?: config('database.default');
            if (!Schema::connection($conn)->hasTable((new SeoRedirect())->getTable())) {
                return collect();
            }

            return SeoRedirect::where('is_active', true)
                ->orderByDesc('hits')
                ->limit(5)
                ->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    protected function getTopNotFound()
    {
        try {
            $conn = config('admin.database.connection') ?: config('database.default');
            if (!Schema::connection($conn)->hasTable((new SeoNotFoundLog())->getTable())) {
                return collect();
            }

            return SeoNotFoundLog::where('is_resolved', false)
                ->orderByDesc('hits')
                ->limit(5)
                ->get();
        } catch (\Throwable) {
            return collect();
        }
    }
}
