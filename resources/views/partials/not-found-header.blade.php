<div class="card mb-3" style="margin-bottom: 1rem !important;">
    <div class="card-body py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="small fw-semibold text-muted">{{ trans('lavero-admin-seo::seo.monitor_status') }}:</span>
            @if($monitorEnabled)
                <span class="badge bg-success">{{ trans('lavero-admin-seo::seo.enabled') }}</span>
            @else
                <span class="badge bg-danger">{{ trans('lavero-admin-seo::seo.disabled') }}</span>
            @endif
            <span class="badge bg-warning">{{ trans('lavero-admin-seo::seo.unresolved') }}: {{ number_format((int) $openCount) }}</span>
            <span class="la-badge la-badge--neutral la-tabular">{{ trans('lavero-admin-seo::seo.total_hits_label') }}: {{ number_format((int) $totalHits) }}</span>
            @if($ignoreAssets)
                <span class="small text-muted d-none d-md-inline">· {{ trans('lavero-admin-seo::seo.monitor_404_ignore_assets') }}</span>
            @endif
        </div>
        <a href="{{ route('seo.settings') }}" class="btn btn-xs btn-outline-secondary text-nowrap">
            <i class="icon-cog me-1"></i>{{ trans('lavero-admin-seo::seo.open_settings') }}
        </a>
    </div>
</div>
