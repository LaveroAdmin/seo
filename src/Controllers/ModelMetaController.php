<?php

namespace LaveroAdmin\Admin\Seo\Controllers;

use Illuminate\Support\MessageBag;
use LaveroAdmin\Admin\Controllers\AdminController;
use LaveroAdmin\Admin\Form;
use LaveroAdmin\Admin\Grid;
use LaveroAdmin\Admin\Seo\Models\SeoField;
use LaveroAdmin\Admin\Seo\Models\SeoModelMeta;
use LaveroAdmin\Admin\Show;

class ModelMetaController extends AdminController
{
    protected function title()
    {
        return trans('lavero-admin-seo::seo.model_meta_title');
    }

    protected function grid(): Grid
    {
        $grid = new Grid(new SeoModelMeta());
        $grid->model()->orderByDesc('id');
        $grid->disableCreateButton();

        $grid->column('id', __('admin.id'))->sortable();
        $grid->column('seoable_type', trans('lavero-admin-seo::seo.model_type'))->display(function ($type) {
            return '<code class="la-code">' . e(class_basename((string) $type)) . '</code>';
        })->sortable();
        $grid->column('seoable_id', trans('lavero-admin-seo::seo.model_id'))->sortable();
        $grid->column('title', trans('lavero-admin-seo::seo.meta_page_title'))->limit(45);
        $grid->column('robots', trans('lavero-admin-seo::seo.robots'))->display(function ($robots) {
            $val = trim((string) $robots);

            return $val !== '' ? '<span class="badge bg-info">' . e($val) . '</span>' : '<span class="text-muted">—</span>';
        });
        $grid->column('sitemap_include', 'Sitemap')->switch();
        $grid->column('updated_at', trans('admin.updated_at'))->sortable();

        $grid->filter(function (Grid\Filter $filter) {
            $filter->disableIdFilter();
            $filter->like('seoable_type', trans('lavero-admin-seo::seo.model_type'));
            $filter->equal('seoable_id', trans('lavero-admin-seo::seo.model_id'));
            $filter->like('title', trans('lavero-admin-seo::seo.meta_page_title'));
        });

        return $grid;
    }

    protected function detail($id): Show
    {
        $show = new Show(SeoModelMeta::findOrFail($id));

        $show->field('id', __('admin.id'));
        $show->field('seoable_type', trans('lavero-admin-seo::seo.model_type'));
        $show->field('seoable_id', trans('lavero-admin-seo::seo.model_id'));
        $show->field('title', trans('lavero-admin-seo::seo.meta_page_title'));
        $show->field('description', trans('lavero-admin-seo::seo.meta_description'));
        $show->field('keywords', trans('lavero-admin-seo::seo.meta_keywords'));
        $show->field('robots', trans('lavero-admin-seo::seo.robots'));
        $show->field('canonical_url', trans('lavero-admin-seo::seo.canonical_url'));
        $show->field('og_title', 'og:title');
        $show->field('og_description', 'og:description');
        $show->field('og_image', 'og:image');
        $show->field('og_type', 'og:type');
        $show->field('schema_json', 'JSON-LD');
        $show->field('sitemap_include', 'Sitemap');
        $show->field('sitemap_changefreq', trans('lavero-admin-seo::seo.changefreq'));
        $show->field('sitemap_priority', trans('lavero-admin-seo::seo.priority'));
        $show->field('extra', trans('lavero-admin-seo::seo.tab_custom_fields'))->json();
        $show->field('created_at');
        $show->field('updated_at');

        return $show;
    }

    protected function form(): Form
    {
        $form = new Form(new SeoModelMeta());

        $form->display('seoable_type', trans('lavero-admin-seo::seo.model_type'));
        $form->display('seoable_id', trans('lavero-admin-seo::seo.model_id'));
        $form->text('title', trans('lavero-admin-seo::seo.meta_page_title'));
        $form->switch('raw_title', trans('lavero-admin-seo::seo.raw_title'))->default(0);
        $form->textarea('description', trans('lavero-admin-seo::seo.meta_description'))->rows(3);
        $form->text('keywords', trans('lavero-admin-seo::seo.meta_keywords'));
        $form->select('robots', trans('lavero-admin-seo::seo.robots'))->options([
            ''                 => trans('lavero-admin-seo::seo.inherit_default'),
            'index, follow'    => 'index, follow',
            'noindex, follow'  => 'noindex, follow',
            'index, nofollow'  => 'index, nofollow',
            'noindex, nofollow'=> 'noindex, nofollow',
        ])->default('');
        $form->text('canonical_url', trans('lavero-admin-seo::seo.canonical_url'));
        $form->text('og_title', 'og:title');
        $form->textarea('og_description', 'og:description')->rows(2);
        $form->image('og_image', 'og:image')->removable();
        $form->select('og_type', 'og:type')->options([
            ''        => trans('lavero-admin-seo::seo.inherit_default'),
            'website' => 'website',
            'article' => 'article',
            'product' => 'product',
        ])->default('');
        $form->select('twitter_card', trans('lavero-admin-seo::seo.twitter_card'))->options([
            ''                    => trans('lavero-admin-seo::seo.inherit_default'),
            'summary_large_image' => 'summary_large_image',
            'summary'             => 'summary',
        ])->default('');
        $form->text('twitter_title', 'twitter:title');
        $form->textarea('twitter_description', 'twitter:description')->rows(2);
        $form->textarea('schema_json', 'JSON-LD')->rows(3);

        $routeId = request()->route('model_metum') ?? request()->route('id');
        $targetModel = $routeId ? SeoModelMeta::find($routeId) : null;
        $customFields = SeoField::getForModel($targetModel?->seoable_type);
        if (!empty($customFields)) {
            $form->embeds('extra', trans('lavero-admin-seo::seo.tab_custom_fields'), function (Form\EmbeddedForm $embed) use ($customFields): void {
                foreach ($customFields as $cf) {
                    $key = (string) ($cf['key'] ?? '');
                    if ($key === '') {
                        continue;
                    }
                    $label = (string) ($cf['label'] ?: $key);
                    $type = (string) ($cf['field_type'] ?? 'text');
                    if ($type === 'switch') {
                        $embed->switch($key, $label);
                    } elseif ($type === 'textarea' || $type === 'json') {
                        $embed->textarea($key, $label)->rows(3);
                    } elseif ($type === 'select') {
                        $embed->select($key, $label)->options((array) ($cf['options'] ?? []));
                    } else {
                        $embed->text($key, $label)->placeholder((string) ($cf['placeholder'] ?? ''));
                    }
                }
            });
        }
        $form->switch('sitemap_include', 'Sitemap')->default(1);
        $form->select('sitemap_changefreq', trans('lavero-admin-seo::seo.changefreq'))->options([
            'always'  => 'always',
            'hourly'  => 'hourly',
            'daily'   => 'daily',
            'weekly'  => 'weekly',
            'monthly' => 'monthly',
            'yearly'  => 'yearly',
            'never'   => 'never',
        ])->default('weekly');
        $form->select('sitemap_priority', trans('lavero-admin-seo::seo.priority'))->options([
            '1.0' => '1.0', '0.9' => '0.9', '0.8' => '0.8', '0.7' => '0.7',
            '0.6' => '0.6', '0.5' => '0.5', '0.4' => '0.4', '0.3' => '0.3',
        ])->default('0.7');

        $form->saving(function () {
            $schema = trim((string) request()->input('schema_json', ''));
            if ($schema !== '') {
                json_decode($schema, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    return back()->withInput()->withErrors(new MessageBag([
                        'schema_json' => trans('lavero-admin-seo::seo.invalid_json_ld'),
                    ]));
                }
            }

            return null;
        });

        return $form;
    }
}
