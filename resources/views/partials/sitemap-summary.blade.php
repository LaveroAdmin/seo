<style>
    .seo-sitemap-card {
        margin-bottom: 1rem !important;
        border-radius: 10px;
    }
    .seo-sitemap-card > .card-body {
        padding: 1.15rem 1.25rem;
    }
    @media (max-width: 767.98px) {
        .seo-sitemap-card > .card-body {
            padding: 1rem;
        }
        .seo-sitemap-actions {
            width: 100%;
            justify-content: flex-start !important;
        }
    }
</style>

<div class="card seo-sitemap-card">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h5 class="mb-0"><i class="icon-sitemap me-2 text-primary"></i>sitemap.xml</h5>
                @if($enabled)
                    <span class="badge bg-success">{{ trans('lavero-admin-seo::seo.enabled') }}</span>
                @else
                    <span class="badge bg-secondary">{{ trans('lavero-admin-seo::seo.disabled') }}</span>
                @endif
                <span class="badge bg-info">{{ trans('lavero-admin-seo::seo.sitemap_url_count', ['count' => $totalUrls]) }}</span>
                @if($pagesCount > 1)
                    <span class="la-badge la-badge--neutral la-tabular">{{ trans('lavero-admin-seo::seo.sitemap_parts', ['count' => $pagesCount]) }}</span>
                @endif
            </div>
            <div class="small text-muted">
                {{ trans('lavero-admin-seo::seo.sitemap_sources_count', ['count' => $sourcesCount]) }}
                @if(!empty($sources))
                    (<code class="la-code">{{ implode('</code>, <code class="la-code">', $sources) }}</code>)
                @endif
                @if($generatedAt !== '')
                    · {{ trans('lavero-admin-seo::seo.sitemap_cached_at') }}: <code class="la-code">{{ $generatedAt }}</code>
                @endif
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2 seo-sitemap-actions">
            <form action="{{ route('seo.sitemap.toggle-auto') }}" method="POST" class="d-inline" pjax-container>
                @csrf
                <input type="hidden" name="enabled" value="{{ !empty($autoRoutes) ? '0' : '1' }}">
                <button type="submit" class="btn btn-sm {{ !empty($autoRoutes) ? 'btn-soft-success' : 'btn-outline-secondary' }}">
                    <i class="icon-magic me-1"></i>{{ trans('lavero-admin-seo::seo.sitemap_auto_routes') }}: {{ !empty($autoRoutes) ? trans('lavero-admin-seo::seo.enabled') : trans('lavero-admin-seo::seo.disabled') }}
                </button>
            </form>
            <form action="{{ route('seo.sitemap.discover') }}" method="POST" class="d-inline" pjax-container>
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-primary">
                    <i class="icon-search-plus me-1"></i>{{ trans('lavero-admin-seo::seo.sitemap_discover') }}
                </button>
            </form>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="seo-btn-preview-sitemap">
                <i class="icon-eye me-1"></i>{{ trans('lavero-admin-seo::seo.preview_xml') }}
            </button>
            <a href="{{ $sitemapUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">
                <i class="icon-external-link-alt me-1"></i>{{ trans('lavero-admin-seo::seo.robots_open') }}
            </a>
            <form action="{{ route('seo.sitemap.rebuild') }}" method="POST" class="d-inline" pjax-container>
                @csrf
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="icon-sync me-1"></i>{{ trans('lavero-admin-seo::seo.sitemap_rebuild') }}
                </button>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-seo-sitemap-preview" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">sitemap.xml</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <pre class="la-code-block" style="max-height: 60vh;"><code>{{ $previewXml }}</code></pre>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ trans('admin.close') }}</button>
            </div>
        </div>
    </div>
</div>

<script data-exec-on-popstate>
(function () {
    function cleanupBackdrops() {
        if (!document.querySelector('.modal.show')) {
            document.querySelectorAll('.modal-backdrop').forEach(function (b) { b.remove(); });
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('padding-right');
            document.body.style.removeProperty('overflow');
        }
    }

    const modalEl = document.getElementById('modal-seo-sitemap-preview');
    if (modalEl) {
        document.querySelectorAll('body > #modal-seo-sitemap-preview').forEach(function (old) {
            if (old !== modalEl) {
                const inst = bootstrap.Modal.getInstance(old);
                if (inst) inst.dispose();
                old.remove();
            }
        });
        if (modalEl.parentElement !== document.body) {
            document.body.appendChild(modalEl);
        }
        modalEl.addEventListener('hidden.bs.modal', cleanupBackdrops);
    }

    cleanupBackdrops();
    const btn = document.getElementById('seo-btn-preview-sitemap');
    if (btn && modalEl) {
        btn.addEventListener('click', function () {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    }
})();
</script>
