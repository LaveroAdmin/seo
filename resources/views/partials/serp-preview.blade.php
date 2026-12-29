<style>
    .seo-serp-title { color: #1a0dab !important; }
    [data-bs-theme="dark"] .seo-serp-title { color: #8ab4f8 !important; }
</style>
<div class="rounded p-3" id="seo-serp-preview-box" style="background-color: var(--code-bg, #f8fafc); border: 1px solid var(--border-color, #e2e8f0);">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small text-muted">
        <span>{{ trans('lavero-admin-seo::seo.serp_preview_hint') }}</span>
        <div class="d-flex gap-3">
            <span>Title: <strong id="serp-title-len">0</strong>/60</span>
            <span>Desc: <strong id="serp-desc-len">0</strong>/160</span>
        </div>
    </div>
    <div class="rounded p-3" style="background-color: var(--card-bg, #ffffff); border: 1px solid var(--border-color, #e2e8f0);">
        <div class="small text-success text-truncate" id="serp-preview-url">{{ $siteUrl }}/</div>
        <div class="fs-5 fw-normal text-truncate seo-serp-title" id="serp-preview-title">
            {{ $defaultTitle }}
        </div>
        <div class="small text-secondary" id="serp-preview-desc" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
            {{ $defaultDesc }}
        </div>
    </div>
</div>

<script data-exec-on-popstate>
(function () {
    const box = document.getElementById('seo-serp-preview-box');
    if (!box) return;

    const form = box.closest('form');
    if (!form) return;

    const urlInput = form.querySelector('[name="url_pattern"]');
    const titleInput = form.querySelector('[name="title"]');
    const descInput = form.querySelector('[name="description"]');

    const outUrl = document.getElementById('serp-preview-url');
    const outTitle = document.getElementById('serp-preview-title');
    const outDesc = document.getElementById('serp-preview-desc');
    const lenTitle = document.getElementById('serp-title-len');
    const lenDesc = document.getElementById('serp-desc-len');

    const base = @json($siteUrl);
    const siteName = @json($siteName);
    const separator = @json($separator);
    const fallbackTitle = @json($defaultTitle);
    const fallbackDesc = @json($defaultDesc);

    function refreshPreview() {
        const rawPath = (urlInput ? urlInput.value.trim() : '') || '/';
        const cleanPath = rawPath.startsWith('/') ? rawPath : '/' + rawPath;
        outUrl.textContent = base + cleanPath;

        const rawTitle = (titleInput ? titleInput.value.trim() : '') || fallbackTitle;
        const fullTitle = rawTitle && siteName && rawTitle !== siteName
            ? rawTitle + ' ' + separator + ' ' + siteName
            : (rawTitle || siteName);
        outTitle.textContent = fullTitle || 'Page Title';

        const desc = (descInput ? descInput.value.trim() : '') || fallbackDesc;
        outDesc.textContent = desc || 'Meta description preview...';

        const tLen = fullTitle.length;
        lenTitle.textContent = String(tLen);
        lenTitle.className = tLen > 60 ? 'text-danger' : (tLen >= 40 ? 'text-success' : 'text-muted');

        const dLen = desc.length;
        lenDesc.textContent = String(dLen);
        lenDesc.className = dLen > 160 ? 'text-danger' : (dLen >= 100 ? 'text-success' : 'text-muted');
    }

    [urlInput, titleInput, descInput].forEach(function (el) {
        if (el) el.addEventListener('input', refreshPreview);
    });
    refreshPreview();
})();
</script>
