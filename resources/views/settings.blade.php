<style>
    .seo-settings-card {
        margin-bottom: 0 !important;
        border-radius: 10px;
    }
    .seo-settings-card > .card-header {
        padding: 0;
        border-bottom: none;
    }
    .seo-settings-tabs {
        padding: 0.85rem 1.35rem 0;
        gap: 0.25rem;
        border-bottom: 1px solid var(--border-color, #dee2e6);
    }
    .seo-settings-tabs .nav-link {
        padding: 0.65rem 1rem;
        font-weight: 500;
        color: var(--text-muted, #64748b);
    }
    .seo-settings-tabs .nav-link.active {
        background-color: var(--card-bg, #ffffff);
        color: var(--text-color, #0f172a);
        border-color: var(--border-color, #dee2e6) var(--border-color, #dee2e6) var(--card-bg, #ffffff);
    }
    .seo-settings-card > .card-body {
        padding: 1.35rem 1.5rem;
        border-top: none;
    }
    .seo-settings-card > .card-footer {
        padding: 1rem 1.5rem;
        margin-bottom: 0 !important;
        background-color: var(--card-bg, transparent);
        border-top: 1px solid var(--border-color, #e2e8f0);
    }
    .seo-settings-hint {
        background-color: var(--code-bg, #f8fafc);
        border: 1px solid var(--border-color, #e2e8f0);
    }
    @media (max-width: 767.98px) {
        .seo-settings-card > .card-body,
        .seo-settings-card > .card-footer {
            padding: 1rem;
        }
        .seo-settings-tabs {
            padding: 0.75rem 1rem 0;
            flex-wrap: nowrap;
            overflow-x: auto;
            white-space: nowrap;
        }
    }
</style>

<form action="{{ route('seo.settings.save') }}" method="POST" enctype="multipart/form-data" pjax-container>
    @csrf
    <div class="card seo-settings-card">
        <div class="card-header">
            <ul class="nav nav-tabs seo-settings-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#seo-tab-general" type="button" role="tab">
                        <i class="icon-cog me-1"></i>{{ trans('lavero-admin-seo::seo.tab_general') }}
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#seo-tab-social" type="button" role="tab">
                        <i class="icon-share-alt me-1"></i>{{ trans('lavero-admin-seo::seo.tab_social') }}
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#seo-tab-verification" type="button" role="tab">
                        <i class="icon-shield-alt me-1"></i>{{ trans('lavero-admin-seo::seo.tab_verification') }}
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#seo-tab-technical" type="button" role="tab">
                        <i class="icon-sitemap me-1"></i>{{ trans('lavero-admin-seo::seo.tab_technical') }}
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body">
            <div class="tab-content">
                {{-- General & Meta Defaults --}}
                <div class="tab-pane fade show active" id="seo-tab-general" role="tabpanel">
                    <div class="row g-3">
                        <div class="col-12 col-md-5">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.site_name') }}</label>
                            <input type="text" name="site_name" class="form-control" value="{{ $settings['site_name'] ?? '' }}" placeholder="{{ config('app.name') }}">
                        </div>
                        <div class="col-12 col-md-2">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.title_separator') }}</label>
                            <input type="text" name="title_separator" class="form-control" value="{{ $settings['title_separator'] ?? '—' }}">
                        </div>
                        <div class="col-12 col-md-5">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.title_template') }}</label>
                            <input type="text" name="title_template" class="form-control font-monospace" value="{{ $settings['title_template'] ?? '{title} {separator} {site_name}' }}">
                            <div class="form-text">{{ trans('lavero-admin-seo::seo.title_template_help') }}</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.default_title') }}</label>
                            <input type="text" name="default_title" class="form-control" value="{{ $settings['default_title'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.default_robots') }}</label>
                            <select name="default_robots" class="form-select">
                                @foreach(['index, follow', 'noindex, follow', 'index, nofollow', 'noindex, nofollow'] as $opt)
                                    <option value="{{ $opt }}" @selected(($settings['default_robots'] ?? 'index, follow') === $opt)>{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.default_description') }}</label>
                            <textarea name="default_description" rows="3" class="form-control">{{ $settings['default_description'] ?? '' }}</textarea>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.meta_keywords') }}</label>
                            <input type="text" name="default_keywords" class="form-control" value="{{ $settings['default_keywords'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.canonical_base') }}</label>
                            <input type="text" name="canonical_base" class="form-control" value="{{ $settings['canonical_base'] ?? '' }}" placeholder="{{ url('/') }}">
                            <div class="form-text">{{ trans('lavero-admin-seo::seo.canonical_base_help') }}</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="p-3 rounded seo-settings-hint h-100">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="seo-auto-canonical" name="auto_canonical" value="1" @checked(($settings['auto_canonical'] ?? '1') === '1')>
                                    <label class="form-check-label fw-semibold" for="seo-auto-canonical">{{ trans('lavero-admin-seo::seo.auto_canonical') }}</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="p-3 rounded seo-settings-hint h-100">
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" id="seo-auto-inject" name="auto_inject_meta" value="1" @checked(($settings['auto_inject_meta'] ?? '0') === '1')>
                                    <label class="form-check-label fw-semibold" for="seo-auto-inject">{{ trans('lavero-admin-seo::seo.auto_inject_meta') }}</label>
                                </div>
                                <div class="form-text mt-0">{{ trans('lavero-admin-seo::seo.auto_inject_meta_help') }}</div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="rounded p-3 seo-settings-hint small mb-0">
                                <strong>Blade:</strong> <code class="la-code">@@seoMeta</code> &nbsp;·&nbsp; <strong>PHP:</strong> <code class="la-code">seo()->setTitle('...')->setDescription('...')</code>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- OpenGraph & Twitter --}}
                <div class="tab-pane fade" id="seo-tab-social" role="tabpanel">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.default_og_type') }}</label>
                            <select name="default_og_type" class="form-select">
                                @foreach(['website', 'article', 'product'] as $ogType)
                                    <option value="{{ $ogType }}" @selected(($settings['default_og_type'] ?? 'website') === $ogType)>{{ $ogType }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">og:locale</label>
                            <input type="text" name="og_locale" class="form-control" value="{{ $settings['og_locale'] ?? '' }}" placeholder="ru_RU">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.default_og_image') }}</label>
                            <input type="text" name="default_og_image" class="form-control mb-1" value="{{ $settings['default_og_image'] ?? '' }}" placeholder="/storage/og-default.jpg">
                            <input type="file" name="default_og_image_file" accept="image/*" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.twitter_card') }}</label>
                            <select name="twitter_card" class="form-select">
                                @foreach(['summary_large_image', 'summary'] as $tc)
                                    <option value="{{ $tc }}" @selected(($settings['twitter_card'] ?? 'summary_large_image') === $tc)>{{ $tc }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.twitter_site') }}</label>
                            <input type="text" name="twitter_site" class="form-control" value="{{ $settings['twitter_site'] ?? '' }}" placeholder="@username">
                        </div>
                    </div>
                </div>

                {{-- Verification & Organization JSON-LD --}}
                <div class="tab-pane fade" id="seo-tab-verification" role="tabpanel">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Google Site Verification</label>
                            <input type="text" name="google_verification" class="form-control font-monospace" value="{{ $settings['google_verification'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Yandex Verification</label>
                            <input type="text" name="yandex_verification" class="form-control font-monospace" value="{{ $settings['yandex_verification'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Bing Verification (msvalidate.01)</label>
                            <input type="text" name="bing_verification" class="form-control font-monospace" value="{{ $settings['bing_verification'] ?? '' }}">
                        </div>

                        <div class="col-12">
                            <hr class="my-2">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="seo-org-schema" name="org_schema_enabled" value="1" @checked(($settings['org_schema_enabled'] ?? '0') === '1')>
                                <label class="form-check-label fw-semibold" for="seo-org-schema">{{ trans('lavero-admin-seo::seo.org_schema_enabled') }}</label>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.org_name') }}</label>
                            <input type="text" name="org_name" class="form-control" value="{{ $settings['org_name'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.org_url') }}</label>
                            <input type="text" name="org_url" class="form-control" value="{{ $settings['org_url'] ?? '' }}" placeholder="{{ url('/') }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.org_logo') }}</label>
                            <input type="text" name="org_logo" class="form-control mb-1" value="{{ $settings['org_logo'] ?? '' }}" placeholder="/storage/logo.png">
                            <input type="file" name="org_logo_file" accept="image/*" class="form-control form-control-sm">
                        </div>

                        <div class="col-12">
                            <hr class="my-2">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="seo-person-schema" name="person_schema_enabled" value="1" @checked(($settings['person_schema_enabled'] ?? '0') === '1')>
                                <label class="form-check-label fw-semibold" for="seo-person-schema">{{ trans('lavero-admin-seo::seo.person_schema_enabled') }}</label>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.person_name') }}</label>
                            <input type="text" name="person_name" class="form-control" value="{{ $settings['person_name'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.person_location') }}</label>
                            <input type="text" name="person_location" class="form-control" value="{{ $settings['person_location'] ?? '' }}" placeholder="Moscow, Russia">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.person_image') }}</label>
                            <input type="text" name="person_image" class="form-control mb-1" value="{{ $settings['person_image'] ?? '' }}" placeholder="/storage/avatar.jpg">
                            <input type="file" name="person_image_file" accept="image/*" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.person_description') }}</label>
                            <textarea name="person_description" rows="2" class="form-control">{{ $settings['person_description'] ?? '' }}</textarea>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.person_same_as') }}</label>
                            <textarea name="person_same_as" rows="2" class="form-control font-monospace" placeholder="https://github.com/username&#10;https://t.me/username">{{ $settings['person_same_as'] ?? '' }}</textarea>
                        </div>

                        <div class="col-12">
                            <hr class="my-2">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="seo-website-schema" name="website_schema_enabled" value="1" @checked(($settings['website_schema_enabled'] ?? '0') === '1')>
                                <label class="form-check-label fw-semibold" for="seo-website-schema">{{ trans('lavero-admin-seo::seo.website_schema_enabled') }}</label>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.website_search_url') }}</label>
                            <input type="text" name="website_search_url" class="form-control font-monospace" value="{{ $settings['website_search_url'] ?? '' }}" placeholder="/search?q={search_term_string}">
                            <div class="form-text">{{ trans('lavero-admin-seo::seo.website_search_url_help') }}</div>
                        </div>
                    </div>
                </div>

                {{-- 404 Monitor & Sitemap --}}
                <div class="tab-pane fade" id="seo-tab-technical" role="tabpanel">
                    <div class="row g-4">
                        <div class="col-12 col-md-6">
                            <div class="p-3 rounded seo-settings-hint mb-3">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="seo-404-enabled" name="monitor_404_enabled" value="1" @checked(($settings['monitor_404_enabled'] ?? '1') === '1')>
                                    <label class="form-check-label fw-semibold" for="seo-404-enabled">{{ trans('lavero-admin-seo::seo.monitor_404_enabled') }}</label>
                                </div>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="seo-404-assets" name="monitor_404_ignore_assets" value="1" @checked(($settings['monitor_404_ignore_assets'] ?? '1') === '1')>
                                    <label class="form-check-label fw-semibold" for="seo-404-assets">{{ trans('lavero-admin-seo::seo.monitor_404_ignore_assets') }}</label>
                                </div>
                            </div>
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.monitor_404_ignore_paths') }}</label>
                            <textarea name="monitor_404_ignore_paths" rows="5" class="form-control font-monospace">{{ $settings['monitor_404_ignore_paths'] ?? '' }}</textarea>
                            <div class="form-text">{{ trans('lavero-admin-seo::seo.one_pattern_per_line') }}</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="p-3 rounded seo-settings-hint mb-3">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="seo-sitemap-enabled" name="sitemap_enabled" value="1" @checked(($settings['sitemap_enabled'] ?? '1') === '1')>
                                    <label class="form-check-label fw-semibold" for="seo-sitemap-enabled">{{ trans('lavero-admin-seo::seo.sitemap_enabled') }}</label>
                                </div>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="seo-sitemap-home" name="sitemap_include_home" value="1" @checked(($settings['sitemap_include_home'] ?? '1') === '1')>
                                    <label class="form-check-label fw-semibold" for="seo-sitemap-home">{{ trans('lavero-admin-seo::seo.sitemap_include_home') }}</label>
                                </div>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="seo-sitemap-meta" name="sitemap_include_meta" value="1" @checked(($settings['sitemap_include_meta'] ?? '1') === '1')>
                                    <label class="form-check-label fw-semibold" for="seo-sitemap-meta">{{ trans('lavero-admin-seo::seo.sitemap_include_meta') }}</label>
                                </div>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="seo-sitemap-auto-routes" name="sitemap_auto_routes" value="1" @checked(($settings['sitemap_auto_routes'] ?? '0') === '1')>
                                    <label class="form-check-label fw-semibold" for="seo-sitemap-auto-routes">{{ trans('lavero-admin-seo::seo.sitemap_auto_routes_label') }}</label>
                                </div>
                            </div>
                            <label class="form-label fw-semibold">{{ trans('lavero-admin-seo::seo.sitemap_exclude_paths') }}</label>
                            <textarea name="sitemap_exclude_paths" rows="4" class="form-control font-monospace">{{ $settings['sitemap_exclude_paths'] ?? '' }}</textarea>
                            <div class="form-text">{{ trans('lavero-admin-seo::seo.one_pattern_per_line') }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end mb-0">
            <button type="submit" class="btn btn-primary px-4">
                <i class="icon-save me-1"></i>{{ trans('admin.save') }}
            </button>
        </div>
    </div>
</form>
