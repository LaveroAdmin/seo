<?php

namespace LaveroAdmin\Admin\Seo\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use LaveroAdmin\Admin\Controllers\AdminController;
use LaveroAdmin\Admin\Form;
use LaveroAdmin\Admin\Grid;
use LaveroAdmin\Admin\Layout\Content;
use LaveroAdmin\Admin\Seo\Models\SeoSetting;
use LaveroAdmin\Admin\Seo\Models\SeoSitemapUrl;
use LaveroAdmin\Admin\Seo\Services\SitemapBuilder;
use LaveroAdmin\Admin\Show;

class SitemapController extends AdminController
{
    protected function title()
    {
        return trans('lavero-admin-seo::seo.sitemap_title');
    }

    public function index(Content $content): Content
    {
        /** @var SitemapBuilder $builder */
        $builder = app(SitemapBuilder::class);
        $payload = $builder->buildCached();

        $summary = view('lavero-admin-seo::partials.sitemap-summary', [
            'enabled'      => SeoSetting::getBool('sitemap_enabled', true),
            'autoRoutes'   => SeoSetting::getBool('sitemap_auto_routes', false),
            'totalUrls'    => (int) ($payload['total_urls'] ?? 0),
            'pagesCount'   => count((array) ($payload['pages'] ?? [])),
            'generatedAt'  => (string) ($payload['generated_at'] ?? ''),
            'sourcesCount' => count(SitemapBuilder::getRegisteredSourceKeys()),
            'sources'      => SitemapBuilder::getRegisteredSourceKeys(),
            'sitemapUrl'   => url('sitemap.xml'),
            'previewXml'   => (string) ($payload['index'] ?? ''),
        ])->render();

        return $content
            ->title($this->title())
            ->description(trans('lavero-admin-seo::seo.sitemap_desc'))
            ->row($summary)
            ->row($this->grid());
    }

    public function rebuild(SitemapBuilder $builder): RedirectResponse
    {
        SitemapBuilder::flushCache();
        $payload = $builder->buildCached();

        admin_toastr(trans('lavero-admin-seo::seo.sitemap_rebuilt', [
            'count' => (int) ($payload['total_urls'] ?? 0),
        ]), 'success');

        return redirect()->route('seo.sitemap.index');
    }

    public function discover(SitemapBuilder $builder): RedirectResponse
    {
        $added = $builder->discoverToDatabase();

        admin_toastr(trans('lavero-admin-seo::seo.sitemap_discovered', [
            'count' => $added,
        ]), 'success');

        return redirect()->route('seo.sitemap.index');
    }

    public function toggleAutoRoutes(Request $request): RedirectResponse
    {
        $enabled = $request->boolean('enabled', !SeoSetting::getBool('sitemap_auto_routes', false));
        SeoSetting::setMany(['sitemap_auto_routes' => $enabled ? '1' : '0']);
        SitemapBuilder::flushCache();

        admin_toastr(
            trans($enabled ? 'lavero-admin-seo::seo.sitemap_auto_routes_enabled' : 'lavero-admin-seo::seo.sitemap_auto_routes_disabled'),
            'success'
        );

        return redirect()->route('seo.sitemap.index');
    }

    protected function grid(): Grid
    {
        $grid = new Grid(new SeoSitemapUrl());
        $grid->model()->orderBy('id', 'desc');

        $grid->column('id', __('admin.id'))->sortable();
        $grid->column('path', trans('lavero-admin-seo::seo.sitemap_path'))->label('default')->sortable();
        $grid->column('changefreq', trans('lavero-admin-seo::seo.changefreq'))->label('info');
        $grid->column('priority', trans('lavero-admin-seo::seo.priority'))->sortable();
        $grid->column('lastmod', trans('lavero-admin-seo::seo.lastmod'))->sortable();
        $grid->column('is_active', trans('lavero-admin-seo::seo.is_active'))->switch();

        $grid->filter(function (Grid\Filter $filter) {
            $filter->disableIdFilter();
            $filter->like('path', trans('lavero-admin-seo::seo.sitemap_path'));
            $filter->equal('is_active', trans('lavero-admin-seo::seo.is_active'))->select([
                1 => trans('lavero-admin-seo::seo.yes'),
                0 => trans('lavero-admin-seo::seo.no'),
            ]);
        });

        return $grid;
    }

    protected function detail($id): Show
    {
        $show = new Show(SeoSitemapUrl::findOrFail($id));

        $show->field('id', __('admin.id'));
        $show->field('path', trans('lavero-admin-seo::seo.sitemap_path'));
        $show->field('changefreq', trans('lavero-admin-seo::seo.changefreq'));
        $show->field('priority', trans('lavero-admin-seo::seo.priority'));
        $show->field('lastmod', trans('lavero-admin-seo::seo.lastmod'));
        $show->field('is_active', trans('lavero-admin-seo::seo.is_active'));
        $show->field('created_at');
        $show->field('updated_at');

        return $show;
    }

    protected function form(): Form
    {
        $form = new Form(new SeoSitemapUrl());

        $form->text('path', trans('lavero-admin-seo::seo.sitemap_path'))
            ->rules('required')
            ->placeholder('/about');

        $form->select('changefreq', trans('lavero-admin-seo::seo.changefreq'))->options([
            'always'  => 'always',
            'hourly'  => 'hourly',
            'daily'   => 'daily',
            'weekly'  => 'weekly',
            'monthly' => 'monthly',
            'yearly'  => 'yearly',
            'never'   => 'never',
        ])->default('weekly');

        $form->select('priority', trans('lavero-admin-seo::seo.priority'))->options([
            '1.0' => '1.0',
            '0.9' => '0.9',
            '0.8' => '0.8',
            '0.7' => '0.7',
            '0.6' => '0.6',
            '0.5' => '0.5',
            '0.4' => '0.4',
            '0.3' => '0.3',
            '0.2' => '0.2',
            '0.1' => '0.1',
        ])->default('0.5');

        $form->datetime('lastmod', trans('lavero-admin-seo::seo.lastmod'));
        $form->switch('is_active', trans('lavero-admin-seo::seo.is_active'))->default(1);

        return $form;
    }
}
