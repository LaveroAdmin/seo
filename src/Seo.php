<?php

namespace LaveroAdmin\Admin\Seo;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LaveroAdmin\Admin\Admin;
use LaveroAdmin\Admin\Extension;
use LaveroAdmin\Admin\Form;
use LaveroAdmin\Admin\Grid;
use LaveroAdmin\Admin\Seo\Models\SeoField;
use LaveroAdmin\Admin\Seo\Models\SeoModelMeta;
use LaveroAdmin\Admin\Seo\Services\SitemapBuilder;
use LaveroAdmin\Admin\Seo\Services\SlugRedirectService;
use LaveroAdmin\Admin\Show;

class Seo extends Extension
{
    public static function boot(): void
    {
        static::registerRoutes();
        Admin::extend('seo', __CLASS__);
    }

    /**
     * Convenience proxy for registering dynamic sitemap.xml URL sources.
     */
    public static function registerSitemapSource(string $key, Closure $resolver): void
    {
        SitemapBuilder::registerSource($key, $resolver);
    }

    /**
     * Register an Eloquent model for sitemap.xml with automatic seo_model_meta filtering (sitemap_include, noindex, priority).
     *
     * @param class-string<Model> $modelClass
     */
    public static function registerModelSitemap(string $key, string $modelClass, Closure $urlResolver, ?Closure $queryModifier = null): void
    {
        SitemapBuilder::registerModelSource($key, $modelClass, $urlResolver, $queryModifier);
    }

    /**
     * Register a custom SEO field stored in seo_model_meta.extra without altering model tables.
     *
     * @param array<string, mixed> $definition
     */
    public static function registerMetaField(string $key, array $definition): void
    {
        SeoField::registerField($key, $definition);
    }

    /**
     * Register Eloquent models for automatic 301 redirects when their slug changes.
     *
     * @param array<class-string<Model>, string|array{pattern: string, label?: string}> $models
     */
    public static function trackSlugRedirects(array $models): void
    {
        SlugRedirectService::registerModels($models);
    }

    /**
     * Attach SEO support to a LaveroAdmin Grid, Form, or Show instance with one call.
     */
    public static function attach(Grid|Form|Show $target, ?string $label = null): Grid|Form|Show
    {
        if ($target instanceof Grid) {
            return static::attachGrid($target, $label);
        }
        if ($target instanceof Form) {
            return static::attachForm($target, $label);
        }

        return static::attachShow($target, $label);
    }

    /**
     * Append a compact SEO status column to any ModelGrid (eager-loads seoMeta when HasSeo is used).
     */
    public static function attachGrid(Grid $grid, ?string $label = null): Grid
    {
        $model = $grid->model()->getModel();
        if ($model instanceof Model && method_exists($model, 'seoMeta')) {
            $grid->model()->with('seoMeta');
        }

        $colLabel = $label ?? trans('lavero-admin-seo::seo.seo_column');
        $grid->column('__lavero_seo_status', $colLabel)->display(function () {
            if (!$this instanceof Model) {
                return '<span class="text-muted">—</span>';
            }

            $meta = ($this->relationLoaded('seoMeta') && method_exists($this, 'seoMeta'))
                ? $this->getRelation('seoMeta')
                : SeoModelMeta::forModel($this);

            if (!$meta instanceof SeoModelMeta) {
                return '<span class="badge bg-light text-muted border">' . e(trans('lavero-admin-seo::seo.seo_empty')) . '</span>';
            }

            $badges = [];
            $titleLen = mb_strlen(trim((string) ($meta->title ?? '')));
            if ($titleLen > 0) {
                $color = $titleLen > 60 ? 'warning' : 'success';
                $badges[] = '<span class="badge bg-' . $color . '" title="' . e((string) $meta->title) . '">Title ' . $titleLen . '</span>';
            } else {
                $badges[] = '<span class="badge bg-light text-muted border">' . e(trans('lavero-admin-seo::seo.seo_empty')) . '</span>';
            }

            if (str_contains(strtolower((string) ($meta->robots ?? '')), 'noindex')) {
                $badges[] = '<span class="badge bg-danger">noindex</span>';
            }
            if (!$meta->sitemap_include) {
                $badges[] = '<span class="badge bg-secondary">no-sitemap</span>';
            }

            return '<div class="d-inline-flex flex-wrap gap-1">' . implode('', $badges) . '</div>';
        });

        if ($model instanceof Model) {
            $grid->filter(static function (Grid\Filter $filter) use ($model): void {
                static::attachGridFilter($filter, $model);
            });
        }

        return $grid;
    }

    /**
     * Register quick SEO status filter scopes (missing SEO, noindex, excluded from sitemap) on a Grid\Filter.
     */
    public static function attachGridFilter(Grid\Filter $filter, ?Model $model = null): void
    {
        $eloquent = $model ?? $filter->getModel()->getModel();
        if (!$eloquent instanceof Model) {
            return;
        }

        $metaInstance = new SeoModelMeta();
        $metaTable = $metaInstance->getTable();
        $metaConn = $metaInstance->getConnectionName();
        $morphType = $eloquent->getMorphClass();
        $modelTable = $eloquent->getTable();
        $modelKey = $eloquent->getKeyName();

        try {
            if (!Schema::connection($metaConn)->hasTable($metaTable)) {
                return;
            }
        } catch (\Throwable) {
            return;
        }

        $driver = $eloquent->getConnection()->getDriverName();
        $castType = match ($driver) {
            'pgsql' => 'VARCHAR',
            'sqlite' => 'TEXT',
            'sqlsrv' => 'VARCHAR(64)',
            default => 'CHAR',
        };
        $castColumn = DB::raw("CAST({$modelTable}.{$modelKey} AS {$castType})");

        $filter->scope('seo_missing', trans('lavero-admin-seo::seo.filter_seo_missing'))
            ->whereNotExists(static function ($q) use ($metaTable, $morphType, $castColumn): void {
                $q->select(DB::raw(1))
                    ->from($metaTable)
                    ->whereColumn("{$metaTable}.seoable_id", $castColumn)
                    ->where("{$metaTable}.seoable_type", $morphType)
                    ->whereNotNull("{$metaTable}.title")
                    ->where("{$metaTable}.title", '<>', '');
            });

        $filter->scope('seo_noindex', trans('lavero-admin-seo::seo.filter_seo_noindex'))
            ->whereExists(static function ($q) use ($metaTable, $morphType, $castColumn): void {
                $q->select(DB::raw(1))
                    ->from($metaTable)
                    ->whereColumn("{$metaTable}.seoable_id", $castColumn)
                    ->where("{$metaTable}.seoable_type", $morphType)
                    ->where("{$metaTable}.robots", 'like', '%noindex%');
            });

        $filter->scope('seo_no_sitemap', trans('lavero-admin-seo::seo.filter_seo_no_sitemap'))
            ->whereExists(static function ($q) use ($metaTable, $morphType, $castColumn): void {
                $q->select(DB::raw(1))
                    ->from($metaTable)
                    ->whereColumn("{$metaTable}.seoable_id", $castColumn)
                    ->where("{$metaTable}.seoable_type", $morphType)
                    ->where("{$metaTable}.sitemap_include", false);
            });
    }

    /**
     * Append SEO tabs directly to the top-level ModelForm tab bar.
     */
    public static function attachForm(Form $form, ?string $label = null): Form
    {
        if ($form->getTab() === null && $form->fields()->isNotEmpty()) {
            $form->tab(trans('lavero-admin-seo::seo.tab_main_form'), static function (): void {
            }, true);
        }

        $form->tab(trans('lavero-admin-seo::seo.seo_tab_search'), static function (Form $f): void {
            $f->seo()->section('search');
        });

        $form->tab(trans('lavero-admin-seo::seo.seo_tab_social'), static function (Form $f): void {
            $f->seo()->section('social');
        });

        $form->tab(trans('lavero-admin-seo::seo.seo_tab_tech'), static function (Form $f): void {
            $f->seo()->section('tech');
        });

        $model = $form->model();
        $modelClass = is_object($model) ? get_class($model) : null;
        if (!empty(SeoField::getForModel($modelClass))) {
            $form->tab(trans('lavero-admin-seo::seo.seo_tab_custom'), static function (Form $f): void {
                $f->seo()->section('custom');
            });
        }

        return $form;
    }

    /**
     * Append SEO summary panel to any Show detail view.
     */
    public static function attachShow(Show $show, ?string $label = null): Show
    {
        $show->field('__lavero_seo_detail', $label ?? trans('lavero-admin-seo::seo.seo_section_title'))->seo();

        return $show;
    }

    protected static function registerRoutes(): void
    {
        parent::routes(function (Router $router) {
            $router->get('seo', 'LaveroAdmin\Admin\Seo\Controllers\OverviewController@index')->name('seo.overview');
            $router->post('seo/inspect', 'LaveroAdmin\Admin\Seo\Controllers\OverviewController@inspect')->name('seo.inspect');

            $router->get('seo/settings', 'LaveroAdmin\Admin\Seo\Controllers\SettingsController@index')->name('seo.settings');
            $router->post('seo/settings', 'LaveroAdmin\Admin\Seo\Controllers\SettingsController@save')->name('seo.settings.save');

            $router->resource('seo/meta', 'LaveroAdmin\Admin\Seo\Controllers\MetaController', ['as' => 'seo']);
            $router->resource('seo/model-meta', 'LaveroAdmin\Admin\Seo\Controllers\ModelMetaController', ['as' => 'seo', 'except' => ['create', 'store']]);
            $router->resource('seo/fields', 'LaveroAdmin\Admin\Seo\Controllers\FieldController', ['as' => 'seo']);

            $router->get('seo/redirects/export', 'LaveroAdmin\Admin\Seo\Controllers\RedirectController@export')->name('seo.redirects.export');
            $router->post('seo/redirects/import', 'LaveroAdmin\Admin\Seo\Controllers\RedirectController@import')->name('seo.redirects.import');
            $router->post('seo/redirects/toggle-slug-auto', 'LaveroAdmin\Admin\Seo\Controllers\RedirectController@toggleSlugAuto')->name('seo.redirects.toggle-slug-auto');
            $router->resource('seo/redirects', 'LaveroAdmin\Admin\Seo\Controllers\RedirectController', ['as' => 'seo']);

            $router->get('seo/404', 'LaveroAdmin\Admin\Seo\Controllers\NotFoundController@index')->name('seo.404');
            $router->post('seo/404/clear', 'LaveroAdmin\Admin\Seo\Controllers\NotFoundController@clear')->name('seo.404.clear');
            $router->delete('seo/404/{id}', 'LaveroAdmin\Admin\Seo\Controllers\NotFoundController@destroy')->name('seo.404.destroy');

            $router->post('seo/sitemap/rebuild', 'LaveroAdmin\Admin\Seo\Controllers\SitemapController@rebuild')->name('seo.sitemap.rebuild');
            $router->post('seo/sitemap/discover', 'LaveroAdmin\Admin\Seo\Controllers\SitemapController@discover')->name('seo.sitemap.discover');
            $router->post('seo/sitemap/toggle-auto', 'LaveroAdmin\Admin\Seo\Controllers\SitemapController@toggleAutoRoutes')->name('seo.sitemap.toggle-auto');
            $router->resource('seo/sitemap', 'LaveroAdmin\Admin\Seo\Controllers\SitemapController', ['as' => 'seo']);

            $router->get('seo/robots', 'LaveroAdmin\Admin\Seo\Controllers\RobotsController@index')->name('seo.robots');
            $router->post('seo/robots', 'LaveroAdmin\Admin\Seo\Controllers\RobotsController@save')->name('seo.robots.save');
        });
    }

    public static function import(): void
    {
        $menuModel = config('admin.database.menu_model', \LaveroAdmin\Admin\Auth\Database\Menu::class);

        $t = static function (string $key, string $fallback): string {
            $translated = trans('lavero-admin-seo::seo.' . $key);

            return $translated !== 'lavero-admin-seo::seo.' . $key ? $translated : $fallback;
        };

        $items = [
            ['title' => $t('overview_title', 'Overview'), 'uri' => 'seo', 'icon' => 'icon-tachometer-alt'],
            ['title' => $t('settings_title', 'Meta Settings'), 'uri' => 'seo/settings', 'icon' => 'icon-cog'],
            ['title' => $t('meta_title', 'Page Meta'), 'uri' => 'seo/meta', 'icon' => 'icon-tags'],
            ['title' => $t('model_meta_title', 'Model Meta'), 'uri' => 'seo/model-meta', 'icon' => 'icon-layer-group'],
            ['title' => $t('fields_title', 'SEO Fields'), 'uri' => 'seo/fields', 'icon' => 'icon-sliders-h'],
            ['title' => $t('redirects', 'Redirects'), 'uri' => 'seo/redirects', 'icon' => 'icon-directions'],
        ];

        if (config('admin.extensions.seo.monitor_404', true)) {
            $items[] = ['title' => $t('not_found_title', '404 Monitor'), 'uri' => 'seo/404', 'icon' => 'icon-exclamation-triangle'];
        }

        $items[] = ['title' => 'Sitemap', 'uri' => 'seo/sitemap', 'icon' => 'icon-sitemap'];
        $items[] = ['title' => 'robots.txt', 'uri' => 'seo/robots', 'icon' => 'icon-file-alt'];

        if (class_exists($menuModel)) {
            $parent = $menuModel::where('title', 'SEO')->where('uri', '')->first();
            if (!$parent) {
                $maxOrder = (int) $menuModel::max('order');
                $parent = $menuModel::create([
                    'parent_id' => 0,
                    'order'     => $maxOrder + 1,
                    'title'     => 'SEO',
                    'icon'      => 'icon-search',
                    'uri'       => '',
                ]);
            }

            $order = (int) $menuModel::where('parent_id', $parent->id)->max('order');
            foreach ($items as $item) {
                $existing = $menuModel::where('uri', $item['uri'])->first();
                if ($existing) {
                    $existing->update([
                        'title' => $item['title'],
                        'icon'  => $item['icon'],
                    ]);
                } else {
                    $menuModel::create([
                        'parent_id' => $parent->id,
                        'order'     => ++$order,
                        'title'     => $item['title'],
                        'icon'      => $item['icon'],
                        'uri'       => $item['uri'],
                    ]);
                }
            }
        } else {
            $legacy = array_map(static fn (array $item) => [
                'title' => $item['title'],
                'path'  => $item['uri'],
                'uri'   => $item['uri'],
                'icon'  => $item['icon'],
            ], $items);
            parent::createMenu('SEO', '', 'icon-search', 0, $legacy);
        }

        parent::createPermission('SEO Manager', 'ext.seo', 'seo*');
    }
}
