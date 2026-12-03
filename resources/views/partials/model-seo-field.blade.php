<div class="card mb-3" id="{{ $uid }}" style="border-radius: 10px;">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2" style="padding: 0.85rem 1.25rem;">
        <span class="fw-semibold">
            <i class="icon-search me-2 text-primary"></i>{{ $sectionLabel }}
        </span>
        <span class="small text-muted">{{ trans('lavero-admin-seo::seo.model_seo_hint') }}</span>
    </div>

    <div class="card-body" style="padding: 1.25rem;">
        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#{{ $uid }}-search" type="button" role="tab">
                    {{ trans('lavero-admin-seo::seo.tab_general') }}
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#{{ $uid }}-social" type="button" role="tab">
                    OpenGraph
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#{{ $uid }}-tech" type="button" role="tab">
                    Sitemap &amp; Schema
                </button>
            </li>
            @if(!empty($customFields))
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#{{ $uid }}-custom" type="button" role="tab">
                        {{ trans('lavero-admin-seo::seo.tab_custom_fields') }}
                        <span class="badge bg-light text-dark border ms-1">{{ count($customFields) }}</span>
                    </button>
                </li>
            @endif
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="{{ $uid }}-search" role="tabpanel">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center">
                            <label class="form-label fw-semibold mb-1">{{ trans('lavero-admin-seo::seo.meta_page_title') }}</label>
                            <span class="small text-muted"><strong class="seo-mf-title-len">0</strong>/60</span>
                        </div>
                        <input type="text" name="{{ $inputKey }}[title]" class="form-control seo-mf-title" value="{{ $values['title'] }}">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-1">
                            <div class="form-text mt-0">{{ trans('lavero-admin-seo::seo.title_length_help') }}</div>
                            <div class="form-check form-switch mb-0">
                                <input type="hidden" name="{{ $inputKey }}[raw_title]" value="0">
                                <input class="form-check-input" type="checkbox" id="{{ $uid }}-raw-title" name="{{ $inputKey }}[raw_title]" value="1" @checked(!empty($values['raw_title']))>
                                <label class="form-check-label small" for="{{ $uid }}-raw-title">{{ trans('lavero-admin-seo::seo.raw_title') }}</label>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center">
                            <label class="form-label fw-semibold mb-1">{{ trans('lavero-admin-seo::seo.meta_description') }}</label>
                            <span class="small text-muted"><strong class="seo-mf-desc-len">0</strong>/160</span>
                        </div>
                        <textarea name="{{ $inputKey }}[description]" rows="2" class="form-control seo-mf-desc">{{ $values['description'] }}</textarea>
                        <div class="form-text">{{ trans('lavero-admin-seo::seo.desc_length_help') }}</div>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.meta_keywords') }}</label>
                        <input type="text" name="{{ $inputKey }}[keywords]" class="form-control" value="{{ $values['keywords'] }}">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.robots') }}</label>
                        <select name="{{ $inputKey }}[robots]" class="form-select">
                            <option value="" @selected($values['robots'] === '')>{{ trans('lavero-admin-seo::seo.inherit_default') }}</option>
                            @foreach(['index, follow', 'noindex, follow', 'index, nofollow', 'noindex, nofollow'] as $rOpt)
                                <option value="{{ $rOpt }}" @selected($values['robots'] === $rOpt)>{{ $rOpt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.canonical_url') }}</label>
                        <input type="text" name="{{ $inputKey }}[canonical_url]" class="form-control" value="{{ $values['canonical_url'] }}" placeholder="/path">
                    </div>

                    <div class="col-12">
                        <div class="rounded p-3" style="background-color: var(--code-bg, #f8fafc); border: 1px solid var(--border-color, #e2e8f0);">
                            <div class="small text-muted mb-1">{{ trans('lavero-admin-seo::seo.serp_preview') }}</div>
                            <div class="small text-success text-truncate">{{ $siteUrl }}</div>
                            <div class="fs-6 fw-normal text-truncate seo-mf-preview-title" style="color: #1a0dab;">{{ $values['title'] ?: $siteName }}</div>
                            <div class="small text-secondary seo-mf-preview-desc">{{ $values['description'] ?: '...' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="{{ $uid }}-social" role="tabpanel">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">og:title</label>
                        <input type="text" name="{{ $inputKey }}[og_title]" class="form-control" value="{{ $values['og_title'] }}">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">og:type</label>
                        <select name="{{ $inputKey }}[og_type]" class="form-select">
                            <option value="" @selected($values['og_type'] === '')>{{ trans('lavero-admin-seo::seo.inherit_default') }}</option>
                            @foreach(['website', 'article', 'product'] as $ogt)
                                <option value="{{ $ogt }}" @selected($values['og_type'] === $ogt)>{{ $ogt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">og:description</label>
                        <textarea name="{{ $inputKey }}[og_description]" rows="2" class="form-control">{{ $values['og_description'] }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">og:image</label>
                        <div class="input-group">
                            <input type="text" name="{{ $inputKey }}[og_image]" class="form-control seo-mf-og-image" value="{{ $values['og_image'] }}" placeholder="/storage/cover.jpg">
                            <button type="button" class="btn btn-outline-secondary seo-mf-og-clear" title="{{ trans('admin.delete') }}">
                                <i class="icon-times"></i>
                            </button>
                        </div>
                        <input type="hidden" name="{{ $inputKey }}[og_image_clear]" value="0" class="seo-mf-og-clear-flag">
                        <input type="file" name="{{ $inputKey }}[og_image_file]" accept="image/*" class="form-control form-control-sm mt-1">
                        <div class="mt-2 seo-mf-og-preview-wrap {{ empty($values['og_image']) ? 'd-none' : '' }}">
                            <img src="{{ $values['og_image'] }}" alt="og:image preview" class="img-thumbnail seo-mf-og-preview" style="max-height: 120px; object-fit: cover;">
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">twitter:card</label>
                        <select name="{{ $inputKey }}[twitter_card]" class="form-select">
                            <option value="" @selected(($values['twitter_card'] ?? '') === '')>{{ trans('lavero-admin-seo::seo.inherit_default') }}</option>
                            @foreach(['summary_large_image', 'summary'] as $tcOpt)
                                <option value="{{ $tcOpt }}" @selected(($values['twitter_card'] ?? '') === $tcOpt)>{{ $tcOpt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-8">
                        <label class="form-label fw-semibold">twitter:title</label>
                        <input type="text" name="{{ $inputKey }}[twitter_title]" class="form-control" value="{{ $values['twitter_title'] ?? '' }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">twitter:description</label>
                        <textarea name="{{ $inputKey }}[twitter_description]" rows="2" class="form-control">{{ $values['twitter_description'] ?? '' }}</textarea>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="{{ $uid }}-tech" role="tabpanel">
                <div class="row g-3">
                    <div class="col-12 col-md-4 d-flex align-items-center">
                        <div class="form-check form-switch mb-0">
                            <input type="hidden" name="{{ $inputKey }}[sitemap_include]" value="0">
                            <input class="form-check-input" type="checkbox" id="{{ $uid }}-sm-inc" name="{{ $inputKey }}[sitemap_include]" value="1" @checked($values['sitemap_include'])>
                            <label class="form-check-label fw-semibold" for="{{ $uid }}-sm-inc">{{ trans('lavero-admin-seo::seo.sitemap_include_record') }}</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.changefreq') }}</label>
                        <select name="{{ $inputKey }}[sitemap_changefreq]" class="form-select">
                            @foreach(['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'] as $freq)
                                <option value="{{ $freq }}" @selected($values['sitemap_changefreq'] === $freq)>{{ $freq }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.priority') }}</label>
                        <select name="{{ $inputKey }}[sitemap_priority]" class="form-select">
                            @foreach(['1.0', '0.9', '0.8', '0.7', '0.6', '0.5', '0.4', '0.3', '0.2', '0.1'] as $prio)
                                <option value="{{ $prio }}" @selected($values['sitemap_priority'] === $prio)>{{ $prio }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">JSON-LD</label>
                        <textarea name="{{ $inputKey }}[schema_json]" rows="3" class="form-control font-monospace" placeholder='{"@context": "https://schema.org", "@type": "Article"}'>{{ $values['schema_json'] }}</textarea>
                        <div class="form-text">{{ trans('lavero-admin-seo::seo.schema_json_help') }}</div>
                    </div>
                </div>
            </div>

            @if(!empty($customFields))
                <div class="tab-pane fade" id="{{ $uid }}-custom" role="tabpanel">
                    <div class="row g-3">
                        @foreach($customFields as $cf)
                            @php
                                $fKey = $cf['key'];
                                $fVal = $values['extra'][$fKey] ?? '';
                                $fType = $cf['field_type'] ?? 'text';
                            @endphp
                            <div class="col-12 {{ in_array($fType, ['textarea', 'json'], true) ? '' : 'col-md-6' }}">
                                @if($fType === 'switch')
                                    <div class="form-check form-switch mt-2">
                                        <input type="hidden" name="{{ $inputKey }}[extra][{{ $fKey }}]" value="0">
                                        <input class="form-check-input" type="checkbox" id="{{ $uid }}-cf-{{ $fKey }}" name="{{ $inputKey }}[extra][{{ $fKey }}]" value="1" @checked(!empty($fVal) && $fVal !== '0')>
                                        <label class="form-check-label fw-semibold" for="{{ $uid }}-cf-{{ $fKey }}">{{ $cf['label'] }}</label>
                                    </div>
                                @elseif($fType === 'textarea' || $fType === 'json')
                                    <label class="form-label fw-semibold">{{ $cf['label'] }}</label>
                                    <textarea name="{{ $inputKey }}[extra][{{ $fKey }}]" rows="3" class="form-control {{ $fType === 'json' ? 'font-monospace' : '' }}" placeholder="{{ $cf['placeholder'] ?? '' }}">{{ is_array($fVal) ? json_encode($fVal, JSON_UNESCAPED_UNICODE) : $fVal }}</textarea>
                                @elseif($fType === 'select')
                                    <label class="form-label fw-semibold">{{ $cf['label'] }}</label>
                                    <select name="{{ $inputKey }}[extra][{{ $fKey }}]" class="form-select">
                                        <option value="">—</option>
                                        @foreach(($cf['options'] ?? []) as $optVal => $optLabel)
                                            <option value="{{ $optVal }}" @selected((string) $fVal === (string) $optVal)>{{ $optLabel }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <label class="form-label fw-semibold">{{ $cf['label'] }}</label>
                                    <input type="{{ $fType === 'url' ? 'url' : 'text' }}" name="{{ $inputKey }}[extra][{{ $fKey }}]" class="form-control" value="{{ $fVal }}" placeholder="{{ $cf['placeholder'] ?? '' }}">
                                @endif
                                @if(!empty($cf['help_text']))
                                    <div class="form-text">{{ $cf['help_text'] }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<script data-exec-on-popstate>
(function () {
    const root = document.getElementById(@json($uid));
    if (!root) return;

    const titleEl = root.querySelector('.seo-mf-title');
    const descEl = root.querySelector('.seo-mf-desc');
    const titleLen = root.querySelector('.seo-mf-title-len');
    const descLen = root.querySelector('.seo-mf-desc-len');
    const outTitle = root.querySelector('.seo-mf-preview-title');
    const outDesc = root.querySelector('.seo-mf-preview-desc');
    const ogImgInput = root.querySelector('.seo-mf-og-image');
    const ogImgWrap = root.querySelector('.seo-mf-og-preview-wrap');
    const ogImgEl = root.querySelector('.seo-mf-og-preview');

    const siteName = @json($siteName);
    const separator = @json($separator);

    function sync() {
        const rawT = titleEl ? titleEl.value.trim() : '';
        const fullT = rawT && siteName && rawT !== siteName ? rawT + ' ' + separator + ' ' + siteName : (rawT || siteName);
        if (titleLen) titleLen.textContent = String(fullT.length);
        if (outTitle) outTitle.textContent = fullT || 'Page Title';

        const rawD = descEl ? descEl.value.trim() : '';
        if (descLen) descLen.textContent = String(rawD.length);
        if (outDesc) outDesc.textContent = rawD || '...';
    }

    function syncOgImage() {
        if (!ogImgInput || !ogImgWrap || !ogImgEl) return;
        const val = ogImgInput.value.trim();
        if (!val) {
            ogImgWrap.classList.add('d-none');
            ogImgEl.removeAttribute('src');
            return;
        }
        ogImgEl.src = val;
        ogImgWrap.classList.remove('d-none');
    }

    if (ogImgEl && ogImgWrap) {
        ogImgEl.addEventListener('error', function () {
            ogImgWrap.classList.add('d-none');
        });
    }
    if (ogImgInput) ogImgInput.addEventListener('input', function () {
        const clearFlag = root.querySelector('.seo-mf-og-clear-flag');
        if (clearFlag) clearFlag.value = '0';
        syncOgImage();
    });
    const ogClearBtn = root.querySelector('.seo-mf-og-clear');
    if (ogClearBtn && ogImgInput) {
        ogClearBtn.addEventListener('click', function () {
            ogImgInput.value = '';
            const clearFlag = root.querySelector('.seo-mf-og-clear-flag');
            if (clearFlag) clearFlag.value = '1';
            syncOgImage();
        });
    }
    if (titleEl) titleEl.addEventListener('input', sync);
    if (descEl) descEl.addEventListener('input', sync);
    sync();
})();
</script>
