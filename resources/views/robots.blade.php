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
    .seo-robots-group {
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: 8px;
        padding: 1rem;
        background-color: var(--code-bg, #f8fafc);
    }
    @media (max-width: 767.98px) {
        .seo-robots-header-actions {
            width: 100%;
            justify-content: flex-start !important;
        }
    }
</style>

<form action="{{ route('seo.robots.save') }}" method="POST" id="seo-robots-form" pjax-container>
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
                <span class="la-badge la-badge--neutral font-monospace text-break">{{ $robotsPath }}</span>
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

            <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 border-bottom mb-3">
                <ul class="nav nav-tabs mb-0 border-bottom-0" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="seo-robots-tab-visual" data-bs-toggle="tab" data-bs-target="#seo-robots-visual-pane" type="button" role="tab">
                            <i class="icon-sliders-h me-1"></i>{{ trans('lavero-admin-seo::seo.robots_visual_tab') }}
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="seo-robots-tab-raw" data-bs-toggle="tab" data-bs-target="#seo-robots-raw-pane" type="button" role="tab">
                            <i class="icon-code me-1"></i>{{ trans('lavero-admin-seo::seo.robots_raw_tab') }}
                        </button>
                    </li>
                </ul>

                <div class="d-flex flex-wrap align-items-center gap-1 pb-2">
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
            </div>

            <div class="tab-content border rounded p-3">
                {{-- Visual Builder --}}
                <div class="tab-pane fade show active" id="seo-robots-visual-pane" role="tabpanel">
                    <div id="seo-robots-groups" class="d-flex flex-column gap-3 mb-3"></div>

                    <div class="mb-3">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="seo-robots-add-group">
                            <i class="icon-plus me-1"></i>{{ trans('lavero-admin-seo::seo.robots_add_group') }}
                        </button>
                    </div>

                    <hr class="my-3">

                    <div class="row g-3">
                        <div class="col-12 col-md-7">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-semibold mb-0">Sitemap URLs</label>
                                <button type="button" class="btn btn-xs btn-outline-secondary" id="seo-robots-fill-sitemap">
                                    + {{ $sitemapUrl }}
                                </button>
                            </div>
                            <textarea id="seo-robots-sitemaps" rows="2" class="form-control font-monospace small" placeholder="{{ $sitemapUrl }}"></textarea>
                            <div class="form-text">{{ trans('lavero-admin-seo::seo.robots_sitemaps_help') }}</div>
                        </div>
                        <div class="col-12 col-md-5">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-semibold mb-0">Host</label>
                                <button type="button" class="btn btn-xs btn-outline-secondary" id="seo-robots-fill-host">
                                    + {{ parse_url($publicUrl, PHP_URL_HOST) ?: request()->getHost() }}
                                </button>
                            </div>
                            <input type="text" id="seo-robots-host" class="form-control font-monospace small" placeholder="{{ parse_url($publicUrl, PHP_URL_HOST) ?: request()->getHost() }}">
                            <div class="form-text">{{ trans('lavero-admin-seo::seo.robots_host_help') }}</div>
                        </div>
                    </div>
                </div>

                {{-- Raw Manual Editor --}}
                <div class="tab-pane fade" id="seo-robots-raw-pane" role="tabpanel">
                    <div class="d-flex flex-wrap align-items-center gap-1 mb-2">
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
                    <textarea id="seo-robots-textarea" name="content" rows="15" spellcheck="false" class="form-control seo-robots-editor">{{ $robotsContent }}</textarea>
                </div>
            </div>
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
    const groupsEl = document.getElementById('seo-robots-groups');
    const sitemapsEl = document.getElementById('seo-robots-sitemaps');
    const hostEl = document.getElementById('seo-robots-host');
    const addGroupBtn = document.getElementById('seo-robots-add-group');
    const visualTabBtn = document.getElementById('seo-robots-tab-visual');
    if (!textarea || !groupsEl) return;

    const adminPrefix = @json($adminPrefix);
    const defaultSitemap = @json($sitemapUrl);
    const defaultHost = @json(parse_url($publicUrl, PHP_URL_HOST) ?: request()->getHost());

    const presets = {
        default: "User-agent: *\nDisallow: " + adminPrefix + "/\n\nSitemap: " + defaultSitemap + "\n",
        allow_all: "User-agent: *\nDisallow:\n",
        disallow_all: "User-agent: *\nDisallow: /\n"
    };

    const messages = {
        blocksAll: @json(trans('lavero-admin-seo::seo.robots_warning_disallow_all')),
        noSitemap: @json(trans('lavero-admin-seo::seo.robots_warning_no_sitemap')),
        addRule: @json(trans('lavero-admin-seo::seo.robots_add_rule')),
        removeGroup: @json(trans('admin.delete')),
        crawlDelay: 'Crawl-delay'
    };

    let state = { groups: [], sitemaps: [], host: '' };
    let syncingFromVisual = false;

    function parseRobotsText(text) {
        const lines = (text || '').split(/\r?\n/);
        const groups = [];
        const sitemaps = [];
        let host = '';
        let current = null;

        lines.forEach(function (raw) {
            const clean = raw.replace(/#.*$/, '').trim();
            if (!clean || !clean.includes(':')) return;
            const idx = clean.indexOf(':');
            const dir = clean.slice(0, idx).trim().toLowerCase();
            const val = clean.slice(idx + 1).trim();

            if (dir === 'user-agent') {
                current = { agent: val || '*', rules: [], crawlDelay: '' };
                groups.push(current);
            } else if (dir === 'sitemap') {
                if (val && sitemaps.indexOf(val) === -1) sitemaps.push(val);
            } else if (dir === 'host') {
                host = val;
            } else if (dir === 'disallow' || dir === 'allow') {
                if (!current) {
                    current = { agent: '*', rules: [], crawlDelay: '' };
                    groups.push(current);
                }
                current.rules.push({ type: dir === 'allow' ? 'Allow' : 'Disallow', path: val });
            } else if (dir === 'crawl-delay') {
                if (!current) {
                    current = { agent: '*', rules: [], crawlDelay: '' };
                    groups.push(current);
                }
                current.crawlDelay = val;
            }
        });

        if (groups.length === 0) {
            groups.push({ agent: '*', rules: [{ type: 'Disallow', path: '' }], crawlDelay: '' });
        }

        return { groups: groups, sitemaps: sitemaps, host: host };
    }

    function serializeToText() {
        const blocks = [];
        state.groups.forEach(function (g) {
            const agent = (g.agent || '*').trim() || '*';
            const lines = ['User-agent: ' + agent];
            if (g.rules.length === 0) {
                lines.push('Disallow:');
            } else {
                g.rules.forEach(function (r) {
                    lines.push((r.type === 'Allow' ? 'Allow' : 'Disallow') + ': ' + (r.path || '').trim());
                });
            }
            if ((g.crawlDelay || '').trim() !== '') {
                lines.push('Crawl-delay: ' + g.crawlDelay.trim());
            }
            blocks.push(lines.join('\n'));
        });

        const footer = [];
        state.sitemaps.forEach(function (sm) {
            if (sm.trim() !== '') footer.push('Sitemap: ' + sm.trim());
        });
        if ((state.host || '').trim() !== '') {
            footer.push('Host: ' + state.host.trim());
        }
        if (footer.length > 0) {
            blocks.push(footer.join('\n'));
        }

        return blocks.join('\n\n') + '\n';
    }

    function syncVisualToTextarea() {
        syncingFromVisual = true;
        textarea.value = serializeToText();
        syncingFromVisual = false;
        runLiveCheck();
    }

    function renderVisual() {
        groupsEl.innerHTML = '';
        state.groups.forEach(function (group, gIdx) {
            const card = document.createElement('div');
            card.className = 'seo-robots-group';

            const header = document.createElement('div');
            header.className = 'd-flex flex-wrap align-items-center justify-content-between gap-2 mb-2';

            const left = document.createElement('div');
            left.className = 'd-flex flex-wrap align-items-center gap-2';

            const agentInput = document.createElement('input');
            agentInput.type = 'text';
            agentInput.className = 'form-control form-control-sm font-monospace';
            agentInput.style.width = '180px';
            agentInput.value = group.agent;
            agentInput.placeholder = 'User-agent (*)';
            agentInput.addEventListener('input', function () {
                group.agent = this.value;
                syncVisualToTextarea();
            });

            const agentSelect = document.createElement('select');
            agentSelect.className = 'form-select form-select-sm';
            agentSelect.style.width = '140px';
            ['*', 'Googlebot', 'Yandex', 'Bingbot', 'DuckDuckBot'].forEach(function (optVal) {
                const opt = document.createElement('option');
                opt.value = optVal;
                opt.textContent = optVal;
                if (group.agent === optVal) opt.selected = true;
                agentSelect.appendChild(opt);
            });
            agentSelect.addEventListener('change', function () {
                group.agent = this.value;
                agentInput.value = this.value;
                syncVisualToTextarea();
            });

            const delayInput = document.createElement('input');
            delayInput.type = 'text';
            delayInput.className = 'form-control form-control-sm font-monospace';
            delayInput.style.width = '120px';
            delayInput.value = group.crawlDelay || '';
            delayInput.placeholder = messages.crawlDelay;
            delayInput.addEventListener('input', function () {
                group.crawlDelay = this.value;
                syncVisualToTextarea();
            });

            left.appendChild(agentSelect);
            left.appendChild(agentInput);
            left.appendChild(delayInput);

            const right = document.createElement('div');
            right.className = 'd-flex align-items-center gap-1';

            const addRuleBtn = document.createElement('button');
            addRuleBtn.type = 'button';
            addRuleBtn.className = 'btn btn-xs btn-outline-primary';
            addRuleBtn.innerHTML = '<i class="icon-plus me-1"></i>' + messages.addRule;
            addRuleBtn.addEventListener('click', function () {
                group.rules.push({ type: 'Disallow', path: '' });
                renderVisual();
                syncVisualToTextarea();
            });
            right.appendChild(addRuleBtn);

            if (state.groups.length > 1) {
                const delGroupBtn = document.createElement('button');
                delGroupBtn.type = 'button';
                delGroupBtn.className = 'btn btn-xs btn-outline-danger';
                delGroupBtn.title = messages.removeGroup;
                delGroupBtn.innerHTML = '<i class="icon-trash"></i>';
                delGroupBtn.addEventListener('click', function () {
                    state.groups.splice(gIdx, 1);
                    renderVisual();
                    syncVisualToTextarea();
                });
                right.appendChild(delGroupBtn);
            }

            header.appendChild(left);
            header.appendChild(right);
            card.appendChild(header);

            const rulesList = document.createElement('div');
            rulesList.className = 'd-flex flex-column gap-2';

            group.rules.forEach(function (rule, rIdx) {
                const row = document.createElement('div');
                row.className = 'input-group input-group-sm';

                const typeSel = document.createElement('select');
                typeSel.className = 'form-select';
                typeSel.style.maxWidth = '130px';
                ['Disallow', 'Allow'].forEach(function (t) {
                    const o = document.createElement('option');
                    o.value = t;
                    o.textContent = t;
                    if (rule.type === t) o.selected = true;
                    typeSel.appendChild(o);
                });
                typeSel.addEventListener('change', function () {
                    rule.type = this.value;
                    syncVisualToTextarea();
                });

                const pathInput = document.createElement('input');
                pathInput.type = 'text';
                pathInput.className = 'form-control font-monospace';
                pathInput.value = rule.path;
                pathInput.placeholder = adminPrefix + '/  (' + 'empty = allow all' + ')';
                pathInput.addEventListener('input', function () {
                    rule.path = this.value;
                    syncVisualToTextarea();
                });

                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'btn btn-outline-secondary';
                delBtn.innerHTML = '<i class="icon-times"></i>';
                delBtn.addEventListener('click', function () {
                    group.rules.splice(rIdx, 1);
                    renderVisual();
                    syncVisualToTextarea();
                });

                row.appendChild(typeSel);
                row.appendChild(pathInput);
                row.appendChild(delBtn);
                rulesList.appendChild(row);
            });

            card.appendChild(rulesList);

            const quick = document.createElement('div');
            quick.className = 'd-flex flex-wrap gap-1 mt-2';
            [adminPrefix + '/', '/*?*', '/storage/'].forEach(function (sample) {
                const chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'btn btn-xs btn-light border';
                chip.textContent = '+ Disallow: ' + sample;
                chip.addEventListener('click', function () {
                    group.rules.push({ type: 'Disallow', path: sample });
                    renderVisual();
                    syncVisualToTextarea();
                });
                quick.appendChild(chip);
            });
            card.appendChild(quick);

            groupsEl.appendChild(card);
        });

        if (sitemapsEl) sitemapsEl.value = state.sitemaps.join('\n');
        if (hostEl) hostEl.value = state.host || '';
    }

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
        if (blocksAll && spans[idx]) spans[idx++].textContent = messages.blocksAll;
        if (hasDirectives && !hasSitemap && spans[idx]) spans[idx].textContent = messages.noSitemap;
    }

    if (addGroupBtn) {
        addGroupBtn.addEventListener('click', function () {
            state.groups.push({ agent: 'Googlebot', rules: [{ type: 'Allow', path: '/' }], crawlDelay: '' });
            renderVisual();
            syncVisualToTextarea();
        });
    }

    if (sitemapsEl) {
        sitemapsEl.addEventListener('input', function () {
            state.sitemaps = this.value.split(/\r?\n/).map(function (s) { return s.trim(); }).filter(Boolean);
            syncVisualToTextarea();
        });
    }

    if (hostEl) {
        hostEl.addEventListener('input', function () {
            state.host = this.value.trim();
            syncVisualToTextarea();
        });
    }

    const fillSitemapBtn = document.getElementById('seo-robots-fill-sitemap');
    if (fillSitemapBtn && sitemapsEl) {
        fillSitemapBtn.addEventListener('click', function () {
            if (state.sitemaps.indexOf(defaultSitemap) === -1) {
                state.sitemaps.push(defaultSitemap);
                sitemapsEl.value = state.sitemaps.join('\n');
                syncVisualToTextarea();
            }
        });
    }

    const fillHostBtn = document.getElementById('seo-robots-fill-host');
    if (fillHostBtn && hostEl) {
        fillHostBtn.addEventListener('click', function () {
            state.host = defaultHost;
            hostEl.value = defaultHost;
            syncVisualToTextarea();
        });
    }

    if (visualTabBtn) {
        visualTabBtn.addEventListener('shown.bs.tab', function () {
            state = parseRobotsText(textarea.value);
            renderVisual();
        });
    }

    document.querySelectorAll('.seo-robots-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const key = this.dataset.preset;
            if (presets[key]) {
                textarea.value = presets[key];
                state = parseRobotsText(textarea.value);
                renderVisual();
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

    textarea.addEventListener('input', function () {
        if (!syncingFromVisual) {
            runLiveCheck();
        }
    });

    state = parseRobotsText(textarea.value);
    renderVisual();
    runLiveCheck();
})();
</script>
