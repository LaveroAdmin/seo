<style>
    .seo-robots-editor {
        font-family: Consolas, Monaco, "Courier New", monospace;
        font-size: 13.5px;
        line-height: 1.6;
        tab-size: 4;
        resize: vertical;
        min-height: 320px;
    }
    .seo-robots-card .card-footer {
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

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div class="small text-muted">{{ trans('lavero-admin-seo::seo.robots_presets') }}:</div>
                <div class="d-flex flex-wrap gap-1">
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
    if (!textarea) return;

    const presets = {
        default: "User-agent: *\nDisallow: {{ $adminPrefix }}/\n\nSitemap: {{ $sitemapUrl }}\n",
        allow_all: "User-agent: *\nDisallow:\n",
        disallow_all: "User-agent: *\nDisallow: /\n"
    };

    document.querySelectorAll('.seo-robots-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const key = this.dataset.preset;
            if (presets[key]) {
                textarea.value = presets[key];
                textarea.focus();
            }
        });
    });
})();
</script>
