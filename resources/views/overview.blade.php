<style>
    .seo-card {
        margin-bottom: 0 !important;
        border-radius: 10px;
    }
    .seo-card > .card-header {
        padding: 0.9rem 1.25rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }
    .seo-card > .card-header .card-title {
        float: none !important;
        font-size: 1rem;
        font-weight: 600;
        line-height: 1.4;
        margin-bottom: 0;
    }
    .seo-card > .card-body {
        padding: 1.25rem;
    }
    .seo-card > .card-body.p-0 {
        padding: 0 !important;
    }
    .seo-kpi-card {
        margin-bottom: 0 !important;
        border-radius: var(--la-radius-lg, 10px);
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    }
    .seo-kpi-card:hover {
        transform: translateY(-1px);
        border-color: var(--la-primary-active, #84cc16);
        box-shadow: var(--la-shadow-md, 0 6px 16px rgba(15, 23, 42, 0.06));
    }
    .seo-kpi-card > .card-body {
        padding: 1rem 1.15rem;
        gap: 1rem;
    }
    .seo-kpi-icon {
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        border-radius: var(--la-radius-md, 8px);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
    }
    .seo-checklist-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.75rem 0;
        border-bottom: 1px solid var(--border-color, #e2e8f0);
    }
    .seo-checklist-item:first-child {
        padding-top: 0;
    }
    .seo-checklist-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    .seo-checklist-item > div:first-child {
        min-width: 0;
    }
    .seo-checklist-item > .badge,
    .seo-checklist-item > code {
        flex-shrink: 0;
    }
    .seo-overview-table thead th,
    .seo-overview-table tbody td {
        padding: 0.75rem 0.9rem;
        vertical-align: middle;
    }
    .seo-overview-table thead th:first-child,
    .seo-overview-table tbody td:first-child {
        padding-left: 1.25rem;
    }
    .seo-overview-table thead th:last-child,
    .seo-overview-table tbody td:last-child {
        padding-right: 1.25rem;
    }
    .seo-inspector-box {
        background-color: var(--la-code-bg, #f8fafc);
        border: 1px solid var(--la-border, #e2e8f0);
    }
    .seo-inspector-html {
        max-height: 180px;
        overflow: auto;
        background-color: var(--la-surface, #ffffff);
        border: 1px solid var(--la-border, #e2e8f0);
        border-radius: var(--la-radius-sm, 6px);
        padding: 0.65rem 0.75rem;
        font-size: 12px;
        line-height: 1.5;
        margin-bottom: 0;
    }
    @media (max-width: 767.98px) {
        .seo-card > .card-header,
        .seo-card > .card-body,
        .seo-kpi-card > .card-body {
            padding: 1rem;
        }
        .seo-overview-table thead th:first-child,
        .seo-overview-table tbody td:first-child {
            padding-left: 1rem;
        }
        .seo-overview-table thead th:last-child,
        .seo-overview-table tbody td:last-child {
            padding-right: 1rem;
        }
        .seo-inspector-form {
            flex-direction: column;
        }
        .seo-inspector-form .btn {
            width: 100%;
        }
    }
</style>

<div class="row g-3 mb-3">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card seo-kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div class="min-w-0">
                    <div class="text-muted small mb-1">{{ trans('lavero-admin-seo::seo.stat_redirects') }}</div>
                    <div class="fs-4 fw-bold lh-sm mb-1">{{ number_format((int) $stats['redirects_active']) }} <span class="fs-6 fw-normal text-muted">/ {{ number_format((int) $stats['redirects_total']) }}</span></div>
                    <div class="small text-muted">{{ trans('lavero-admin-seo::seo.stat_hits', ['hits' => number_format((int) $stats['redirects_hits'])]) }}</div>
                </div>
                <span class="la-kpi-icon la-kpi-icon--success">
                    <i class="icon-directions"></i>
                </span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card seo-kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div class="min-w-0">
                    <div class="text-muted small mb-1">{{ trans('lavero-admin-seo::seo.stat_meta') }}</div>
                    <div class="fs-4 fw-bold lh-sm mb-1">{{ number_format((int) $stats['meta_active']) }}</div>
                    <div class="small text-muted">
                        <a href="{{ route('seo.meta.index') }}" class="text-decoration-none">{{ trans('lavero-admin-seo::seo.manage_meta') }} &rarr;</a>
                    </div>
                </div>
                <span class="la-kpi-icon la-kpi-icon--primary">
                    <i class="icon-tags"></i>
                </span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card seo-kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div class="min-w-0">
                    <div class="text-muted small mb-1">{{ trans('lavero-admin-seo::seo.stat_sitemap') }}</div>
                    <div class="fs-4 fw-bold lh-sm mb-1">{{ number_format((int) $stats['sitemap_urls']) }}</div>
                    <div class="small text-muted">
                        <a href="{{ route('seo.sitemap.index') }}" class="text-decoration-none">{{ trans('lavero-admin-seo::seo.manage_sitemap') }} &rarr;</a>
                    </div>
                </div>
                <span class="la-kpi-icon la-kpi-icon--info">
                    <i class="icon-sitemap"></i>
                </span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card seo-kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div class="min-w-0">
                    <div class="text-muted small mb-1">{{ trans('lavero-admin-seo::seo.stat_404') }}</div>
                    <div class="fs-4 fw-bold lh-sm mb-1 {{ $stats['not_found_open'] > 0 ? 'text-warning' : '' }}">{{ number_format((int) $stats['not_found_open']) }}</div>
                    <div class="small text-muted">
                        <a href="{{ route('seo.404') }}" class="text-decoration-none">{{ trans('lavero-admin-seo::seo.view_404_log') }} &rarr;</a>
                    </div>
                </div>
                <span class="la-kpi-icon la-kpi-icon--warning">
                    <i class="icon-exclamation-triangle"></i>
                </span>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-lg-6">
        <div class="card seo-card h-100">
            <div class="card-header">
                <h5 class="card-title"><i class="icon-check-circle me-2 text-primary"></i>{{ trans('lavero-admin-seo::seo.health_title') }}</h5>
                <a href="{{ route('seo.settings') }}" class="btn btn-xs btn-outline-secondary text-nowrap">{{ trans('lavero-admin-seo::seo.settings_title') }}</a>
            </div>
            <div class="card-body">
                @php
                    $hasMeta = trim((string) ($settings['default_title'] ?? '')) !== '' || trim((string) ($settings['site_name'] ?? '')) !== '';
                    $hasDesc = trim((string) ($settings['default_description'] ?? '')) !== '';
                    $robotsOk = $robotsExists && empty($robotsAnalysis['blocks_all']) && empty($robotsAnalysis['errors']);
                    $sitemapOn = !empty($stats['sitemap_enabled']);
                @endphp

                <div class="seo-checklist-item">
                    <div>
                        <div class="fw-semibold">{{ trans('lavero-admin-seo::seo.check_global_meta') }}</div>
                        <div class="small text-muted">{{ trans('lavero-admin-seo::seo.check_global_meta_desc') }}</div>
                    </div>
                    <span class="badge {{ $hasMeta && $hasDesc ? 'bg-success' : 'bg-warning' }}">
                        {{ $hasMeta && $hasDesc ? trans('lavero-admin-seo::seo.status_ok') : trans('lavero-admin-seo::seo.status_attention') }}
                    </span>
                </div>

                <div class="seo-checklist-item">
                    <div>
                        <div class="fw-semibold">robots.txt</div>
                        <div class="small text-muted">
                            @if(!$robotsExists)
                                {{ trans('lavero-admin-seo::seo.robots_missing') }}
                            @elseif(!empty($robotsAnalysis['blocks_all']))
                                <span class="text-danger fw-semibold">{{ trans('lavero-admin-seo::seo.robots_warning_disallow_all') }}</span>
                            @else
                                {{ trans('lavero-admin-seo::seo.check_robots_ok') }}
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('seo.robots') }}" class="badge text-decoration-none {{ $robotsOk ? 'bg-success' : 'bg-danger' }}">
                        {{ $robotsOk ? trans('lavero-admin-seo::seo.status_ok') : trans('lavero-admin-seo::seo.status_warning') }}
                    </a>
                </div>

                <div class="seo-checklist-item">
                    <div>
                        <div class="fw-semibold">sitemap.xml</div>
                        <div class="small text-muted">{{ trans('lavero-admin-seo::seo.check_sitemap_desc', ['count' => $stats['sitemap_urls']]) }}</div>
                    </div>
                    <span class="badge {{ $sitemapOn ? 'bg-success' : 'bg-secondary' }}">
                        {{ $sitemapOn ? trans('lavero-admin-seo::seo.enabled') : trans('lavero-admin-seo::seo.disabled') }}
                    </span>
                </div>

                <div class="seo-checklist-item">
                    <div>
                        <div class="fw-semibold">{{ trans('lavero-admin-seo::seo.check_blade_usage') }}</div>
                        <div class="small text-muted">{{ trans('lavero-admin-seo::seo.check_blade_usage_desc') }}</div>
                    </div>
                    <code class="la-code small">@@seoMeta</code>
                </div>

                @if(isset($audit))
                    <div class="seo-checklist-item">
                        <div>
                            <div class="fw-semibold">{{ trans('lavero-admin-seo::seo.audit_title') }}</div>
                            <div class="small text-muted">
                                {{ trans('lavero-admin-seo::seo.audit_summary', [
                                    'dup_t' => $audit['duplicate_titles'],
                                    'dup_d' => $audit['duplicate_descriptions'],
                                    'long_t' => $audit['long_titles'],
                                    'missing_d' => $audit['missing_descriptions'],
                                    'noindex' => $audit['noindex_count'],
                                ]) }}
                            </div>
                        </div>
                        @php
                            $auditIssues = $audit['duplicate_titles'] + $audit['duplicate_descriptions'] + $audit['long_titles'] + $audit['long_descriptions'] + $audit['missing_descriptions'];
                        @endphp
                        <a href="{{ route('seo.model-meta.index') }}" class="la-badge text-decoration-none {{ $auditIssues === 0 ? 'la-badge--success' : 'la-badge--warning' }}">
                            {{ $auditIssues === 0 ? trans('lavero-admin-seo::seo.status_ok') : $auditIssues }}
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card seo-card h-100">
            <div class="card-header">
                <h5 class="card-title"><i class="icon-search me-2 text-primary"></i>{{ trans('lavero-admin-seo::seo.inspector_title') }}</h5>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">{{ trans('lavero-admin-seo::seo.inspector_desc') }}</p>
                <form id="seo-inspector-form" class="d-flex gap-2 mb-3 seo-inspector-form">
                    <input type="text" id="seo-inspector-path" class="form-control" placeholder="/catalog/shoes?utm_source=test" value="/">
                    <button type="submit" class="btn btn-primary px-4 text-nowrap">
                        <i class="icon-search me-1"></i>{{ trans('lavero-admin-seo::seo.inspect_btn') }}
                    </button>
                </form>

                <div id="seo-inspector-result" class="d-none rounded p-3 seo-inspector-box small">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div>
                            <strong>{{ trans('lavero-admin-seo::seo.inspector_path') }}:</strong>
                            <code class="la-code" id="ins-path"></code>
                        </div>
                        <a href="#" id="ins-create-redirect" class="btn btn-xs btn-outline-primary d-none">
                            <i class="icon-plus me-1"></i>{{ trans('lavero-admin-seo::seo.create_redirect') }}
                        </a>
                    </div>
                    <div class="mb-2">
                        <strong>{{ trans('lavero-admin-seo::seo.redirects') }}:</strong>
                        <span id="ins-redirect"></span>
                    </div>
                    <div class="mb-2">
                        <strong>robots.txt:</strong>
                        <span id="ins-robots-file"></span>
                    </div>
                    <div class="mb-2">
                        <strong>{{ trans('lavero-admin-seo::seo.meta_title') }}:</strong>
                        <span id="ins-meta-rule" class="text-muted"></span>
                    </div>
                    <div class="ps-2 border-start border-2 border-primary mb-2">
                        <div class="mb-1"><strong>Title:</strong> <span id="ins-title"></span></div>
                        <div class="mb-1"><strong>Description:</strong> <span id="ins-desc"></span></div>
                        <div class="mb-1"><strong>Robots:</strong> <code class="la-code" id="ins-meta-robots"></code></div>
                        <div><strong>Canonical:</strong> <span id="ins-canonical" class="text-break"></span></div>
                    </div>
                    <div class="mt-2">
                        <div class="text-muted mb-1 fw-semibold">{{ trans('lavero-admin-seo::seo.inspector_rendered_tags') }}:</div>
                        <pre class="seo-inspector-html"><code id="ins-html"></code></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="card seo-card h-100">
            <div class="card-header">
                <h5 class="card-title">{{ trans('lavero-admin-seo::seo.top_redirects') }}</h5>
                <a href="{{ route('seo.redirects.index') }}" class="btn btn-xs btn-outline-secondary text-nowrap">{{ trans('lavero-admin-seo::seo.view_all') }}</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 seo-overview-table">
                        <thead>
                        <tr>
                            <th>{{ trans('lavero-admin-seo::seo.source_path') }}</th>
                            <th>{{ trans('lavero-admin-seo::seo.target_url') }}</th>
                            <th class="text-end">{{ trans('lavero-admin-seo::seo.hits') }}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($topRedirects as $row)
                            <tr>
                                <td><code class="la-code">{{ $row->source_path }}</code></td>
                                <td class="text-truncate" style="max-width: 220px;">{{ $row->target_url ?: '410 Gone' }}</td>
                                <td class="text-end fw-semibold">{{ number_format((int) $row->hits) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">{{ trans('admin.empty_grid') }}</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card seo-card h-100">
            <div class="card-header">
                <h5 class="card-title">{{ trans('lavero-admin-seo::seo.top_404') }}</h5>
                <a href="{{ route('seo.404') }}" class="btn btn-xs btn-outline-secondary text-nowrap">{{ trans('lavero-admin-seo::seo.view_all') }}</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 seo-overview-table">
                        <thead>
                        <tr>
                            <th>{{ trans('lavero-admin-seo::seo.source_path') }}</th>
                            <th class="text-end">{{ trans('lavero-admin-seo::seo.hits') }}</th>
                            <th class="text-end">{{ trans('lavero-admin-seo::seo.quick_action') }}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($top404 as $row)
                            <tr>
                                <td><code class="la-code">{{ $row->path }}</code></td>
                                <td class="text-end fw-semibold">{{ number_format((int) $row->hits) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('seo.redirects.create', ['source_path' => $row->path]) }}" class="btn btn-xs btn-primary text-nowrap">
                                        {{ trans('lavero-admin-seo::seo.create_redirect') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">{{ trans('admin.empty_grid') }}</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script data-exec-on-popstate>
(function () {
    const form = document.getElementById('seo-inspector-form');
    if (!form) return;

    const input = document.getElementById('seo-inspector-path');
    const resultBox = document.getElementById('seo-inspector-result');
    const inspectUrl = @json(route('seo.inspect'));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const labels = {
        none: @json(trans('lavero-admin-seo::seo.inspector_no_redirect')),
        allowed: @json(trans('lavero-admin-seo::seo.inspector_allowed')),
        disallowed: @json(trans('lavero-admin-seo::seo.inspector_disallowed')),
        missingRobots: @json(trans('lavero-admin-seo::seo.robots_missing')),
        globalDefaults: @json(trans('lavero-admin-seo::seo.inspector_global_fallback'))
    };

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        fetch(inspectUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ path: input.value || '/' })
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            resultBox.classList.remove('d-none');
            document.getElementById('ins-path').textContent = data.path || '/';

            const redirEl = document.getElementById('ins-redirect');
            const createRedirectBtn = document.getElementById('ins-create-redirect');
            if (data.redirect) {
                const targetText = data.redirect.target_url ? (' -> ' + data.redirect.target_url) : ' (410 Gone)';
                redirEl.innerHTML = '<span class="badge bg-info me-1">' + data.redirect.status_code + '</span><span class="text-break"></span>';
                redirEl.lastChild.textContent = data.redirect.source_path + targetText;
                createRedirectBtn.classList.add('d-none');
            } else {
                redirEl.textContent = labels.none;
                if (data.create_redirect_url && (data.path || '/') !== '/') {
                    createRedirectBtn.href = data.create_redirect_url;
                    createRedirectBtn.classList.remove('d-none');
                } else {
                    createRedirectBtn.classList.add('d-none');
                }
            }

            const robotsFileEl = document.getElementById('ins-robots-file');
            if (!data.robots_exists) {
                robotsFileEl.innerHTML = '<span class="badge bg-secondary"></span>';
                robotsFileEl.firstChild.textContent = labels.missingRobots;
            } else if (data.robots_allowed) {
                robotsFileEl.innerHTML = '<span class="badge bg-success"></span>';
                robotsFileEl.firstChild.textContent = labels.allowed;
            } else {
                robotsFileEl.innerHTML = '<span class="badge bg-danger"></span>';
                robotsFileEl.firstChild.textContent = labels.disallowed;
            }

            const meta = data.meta || {};
            document.getElementById('ins-meta-rule').textContent = meta.matched_rule ? meta.matched_rule : labels.globalDefaults;
            document.getElementById('ins-title').textContent = meta.title || '—';
            document.getElementById('ins-desc').textContent = meta.description || '—';
            document.getElementById('ins-meta-robots').textContent = meta.robots || '—';
            document.getElementById('ins-canonical').textContent = meta.canonical || '—';
            document.getElementById('ins-html').textContent = data.rendered_html || '—';
        });
    });
})();
</script>
