@php
    $autoSlugEnabled = \LaveroAdmin\Admin\Seo\Services\SlugRedirectService::isEnabled();
@endphp
<div class="d-inline-flex flex-wrap gap-1 align-items-center">
    <form action="{{ route('seo.redirects.toggle-slug-auto') }}" method="POST" class="d-inline" pjax-container>
        @csrf
        <input type="hidden" name="enabled" value="{{ $autoSlugEnabled ? '0' : '1' }}">
        <button type="submit" class="btn btn-sm {{ $autoSlugEnabled ? 'btn-outline-success' : 'btn-outline-secondary' }}">
            <i class="icon-sync-alt me-1"></i>{{ trans('lavero-admin-seo::seo.auto_slug_redirects') }}: {{ $autoSlugEnabled ? trans('lavero-admin-seo::seo.enabled') : trans('lavero-admin-seo::seo.disabled') }}
        </button>
    </form>
    <a href="{{ route('seo.redirects.export') }}" class="btn btn-sm btn-outline-secondary">
        <i class="icon-download me-1"></i>{{ trans('lavero-admin-seo::seo.export_csv') }}
    </a>
    <button type="button" class="btn btn-sm btn-outline-secondary" id="seo-btn-import-csv">
        <i class="icon-upload me-1"></i>{{ trans('lavero-admin-seo::seo.import_csv') }}
    </button>
</div>

<div class="modal fade" id="modal-seo-redirect-import" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" action="{{ route('seo.redirects.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ trans('lavero-admin-seo::seo.import_csv') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">{{ trans('lavero-admin-seo::seo.import_csv_hint') }}</p>
                <div class="small bg-light border rounded p-2 font-monospace mb-3">
                    source_path,target_url,match_type,status_code,preserve_query,is_active,note<br>
                    /old-page,/new-page,exact,301,1,1,Migrated
                </div>
                <input type="file" name="csv_file" accept=".csv,text/csv,text/plain" class="form-control" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ trans('admin.cancel') }}</button>
                <button type="submit" class="btn btn-primary">{{ trans('lavero-admin-seo::seo.import_submit') }}</button>
            </div>
        </form>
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

    function mountModal(id) {
        const current = document.getElementById(id);
        if (!current) return null;
        document.querySelectorAll('body > #' + id).forEach(function (old) {
            if (old !== current) {
                const inst = bootstrap.Modal.getInstance(old);
                if (inst) inst.dispose();
                old.remove();
            }
        });
        if (current.parentElement !== document.body) {
            document.body.appendChild(current);
        }
        current.addEventListener('hidden.bs.modal', cleanupBackdrops);
        return current;
    }

    cleanupBackdrops();
    const modalEl = mountModal('modal-seo-redirect-import');
    const btn = document.getElementById('seo-btn-import-csv');
    if (btn && modalEl) {
        btn.addEventListener('click', function () {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    }
})();
</script>
