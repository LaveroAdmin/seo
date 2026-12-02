<style>
    .seo-robots-card {
        margin-bottom: 0 !important;
        border-radius: 10px;
    }
    .seo-robots-card > .card-header {
        padding: 0.9rem 1.25rem;
    }
    .seo-robots-card > .card-header .card-title {
        float: none !important;
        font-size: 1rem;
        font-weight: 600;
        line-height: 1.4;
    }
    .seo-robots-card > .card-body {
        padding: 1.25rem;
    }
    .seo-robots-editor {
        font-family: Consolas, Monaco, "Courier New", monospace;
        font-size: 13.5px;
        line-height: 1.6;
        tab-size: 4;
        resize: vertical;
        min-height: 320px;
    }
    .seo-robots-card > .card-footer {
        padding: 1rem 1.25rem;
        margin-bottom: 0 !important;
    }
    @media (max-width: 767.98px) {
        .seo-robots-header-actions {
            width: 100%;
            justify-content: flex-start !important;
        }
    }
</style>

<form action="{{ route('seo.robots.save') }}" method="POST" pjax-container>
    @csrf
    <div class="card seo-robots-card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h5 class="card-title mb-0">
                    <i class="icon-file-alt me-2 text-primary"></i>robots.txt
                </h5>
                @if($exists)
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                        {{ trans('lavero-admin-seo::seo.robots_exists') }}
                    </span>
                @else
                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25">
                        {{ trans('lavero-admin-seo::seo.robots_missing') }}
                    </span>
                @endif
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 seo-robots-header-actions">
                <span class="badge bg-light text-muted border font-monospace text-break">{{ $robotsPath }}</span>
                <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-secondary">
                    <i class="icon-external-link-alt me-1"></i> {{ trans('lavero-admin-seo::seo.robots_open') }}
                </a>
            </div>
        </div>

        <div class="card-body">
            @if(!$writable)
                <div class="alert alert-warning small mb-3">
                    <i class="icon-exclamation-triangle me-1"></i>
                    {{ trans('lavero-admin-seo::seo.robots_write_error') }}
                </div>
            @endif

            <div id="seo-robots-diagnostics">
                @if(!empty($analysis['errors']))
                    <div class="alert alert-danger small mb-2">
                        <ul class="mb-0 ps-3">
                            @foreach($analysis['errors'] as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if(!empty($analysis['warnings']))
                    <div class="alert alert-{{ !empty($analysis['blocks_all']) ? 'danger' : 'warning' }} small mb-3">
                        <ul class="mb-0 ps-3">
                            @foreach($analysis['warnings'] as $warn)
                                <li>{{ $warn }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-1">
                    <span class="small text-muted me-1">{{ trans('lavero-admin-seo::seo.robots_presets') }}:</span>
                    <button type="button" class="btn btn-xs btn-outline-secondary seo-robots-preset" data-preset="default">
                        {{ trans('lavero-admin-seo::seo.preset_recommended') }}
                    </button>
                    <button type="button" class="btn btn-xs btn-outline-secondary seo-robots-preset" data-preset="allow_all">
                        {{ trans('lavero-admin-seo::seo.preset_allow_all') }}
                    </button>
                    <button type="button" class="btn btn-xs btn-outline-secondary seo-robots-preset" data-preset="disallow_all">
                        {{ trans('lavero-admin-seo::seo.preset_disallow_all') }}
                    </button>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-1">
                    <span class="small text-muted me-1">{{ trans('lavero-admin-seo::seo.robots_insert_rule') }}:</span>
                    <button type="button" class="btn btn-xs btn-outline-secondary seo-robots-append" data-snippet="Disallow: {{ $adminPrefix }}/">
                        + Disallow {{ $adminPrefix }}
                    </button>
                    <button type="button" class="btn btn-xs btn-outline-secondary seo-robots-append" data-snippet="Disallow: /*?*">
                        + Disallow /*?*
                    </button>
                    <button type="button" class="btn btn-xs btn-outline-secondary seo-robots-append" data-snippet="Sitemap: {{ $sitemapUrl }}">
                        + Sitemap
                    </button>
                </div>
            </div>

            <textarea id="seo-robots-textarea" name="content" rows="15" spellcheck="false" class="form-control seo-robots-editor">{{ $robotsContent }}</textarea>
        </div>

        <div class="card-footer d-flex flex-wrap align-items-center justify-content-between gap-2 mb-0">
            <div class="small text-muted">
                @if($exists)
                    {{ trans('lavero-admin-seo::seo.robots_meta', ['size' => $fileSize, 'updated' => $updatedAt]) }}
                @else
                    {{ trans('lavero-admin-seo::seo.robots_not_created_hint') }}
                @endif
            </div>
            <button type="submit" class="btn btn-primary px-4">
                <i class="icon-save me-1"></i> {{ trans('admin.save') }}
            </button>
        </div>
    </div>
</form>

<script data-exec-on-popstate>
(function () {
    const textarea = document.getElementById('seo-robots-textarea');
    const diagnostics = document.getElementById('seo-robots-diagnostics');
    if (!textarea) return;

    const presets = {
        default: "User-agent: *\nDisallow: {{ $adminPrefix }}/\n\nSitemap: {{ $sitemapUrl }}\n",
        allow_all: "User-agent: *\nDisallow:\n",
        disallow_all: "User-agent: *\nDisallow: /\n"
    };

    const messages = {
        blocksAll: @json(trans('lavero-admin-seo::seo.robots_warning_disallow_all')),
        noSitemap: @json(trans('lavero-admin-seo::seo.robots_warning_no_sitemap'))
    };

    function runLiveCheck() {
        if (!diagnostics) return;
        const lines = textarea.value.split(/\r?\n/);
        let inStarAgent = false;
        let blocksAll = false;
        let hasSitemap = false;
        let hasDirectives = false;

        lines.forEach(function (raw) {
            const clean = raw.replace(/#.*$/, '').trim();
            if (!clean || !clean.includes(':')) return;
            hasDirectives = true;
            const idx = clean.indexOf(':');
            const dir = clean.slice(0, idx).trim().toLowerCase();
            const val = clean.slice(idx + 1).trim();
            if (dir === 'user-agent') {
                inStarAgent = (val === '*');
            } else if (dir === 'disallow' && val === '/' && inStarAgent) {
                blocksAll = true;
            } else if (dir === 'sitemap' && val !== '') {
                hasSitemap = true;
            }
        });

        const alerts = [];
        if (blocksAll) {
            alerts.push('<div class="alert alert-danger small mb-2"><i class="icon-exclamation-triangle me-1"></i><span></span></div>');
        }
        if (hasDirectives && !hasSitemap) {
            alerts.push('<div class="alert alert-warning small mb-3"><i class="icon-info-circle me-1"></i><span></span></div>');
        }

        diagnostics.innerHTML = alerts.join('');
        const spans = diagnostics.querySelectorAll('span');
        let idx = 0;
        if (blocksAll && spans[idx]) {
            spans[idx++].textContent = messages.blocksAll;
        }
        if (hasDirectives && !hasSitemap && spans[idx]) {
            spans[idx].textContent = messages.noSitemap;
        }
    }

    document.querySelectorAll('.seo-robots-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const key = this.dataset.preset;
            if (presets[key]) {
                textarea.value = presets[key];
                textarea.focus();
                runLiveCheck();
            }
        });
    });

    document.querySelectorAll('.seo-robots-append').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const snippet = this.dataset.snippet || '';
            if (!snippet) return;
            if (textarea.value.indexOf(snippet) === -1) {
                const prefix = textarea.value !== '' && !textarea.value.endsWith('\n') ? '\n' : '';
                textarea.value += prefix + snippet + '\n';
            }
            textarea.focus();
            runLiveCheck();
        });
    });

    textarea.addEventListener('input', runLiveCheck);
})();
</script>
