<?php

namespace LaveroAdmin\Admin\Seo\Controllers;

use Illuminate\Support\MessageBag;
use LaveroAdmin\Admin\Controllers\AdminController;
use LaveroAdmin\Admin\Form;
use LaveroAdmin\Admin\Grid;
use LaveroAdmin\Admin\Seo\Models\SeoMeta;
use LaveroAdmin\Admin\Seo\Models\SeoRedirect;
use LaveroAdmin\Admin\Seo\Models\SeoSetting;
use LaveroAdmin\Admin\Show;

class MetaController extends AdminController
{
    protected function title()
    {
        return trans('lavero-admin-seo::seo.meta_title');
    }

    protected function grid(): Grid
    {
        $grid = new Grid(new SeoMeta());
        $grid->model()->orderByDesc('priority')->orderByDesc('id');

        $grid->column('id', __('admin.id'))->sortable();
        $grid->column('url_pattern', trans('lavero-admin-seo::seo.url_pattern'))->label('default')->sortable();
        $grid->column('match_type', trans('lavero-admin-seo::seo.match_type'))->using([
            SeoMeta::MATCH_EXACT    => trans('lavero-admin-seo::seo.match_exact'),
            SeoMeta::MATCH_WILDCARD => trans('lavero-admin-seo::seo.match_wildcard'),
        ])->label([
            SeoMeta::MATCH_EXACT    => 'info',
            SeoMeta::MATCH_WILDCARD => 'warning',
        ]);
        $grid->column('title', trans('lavero-admin-seo::seo.meta_page_title'))->limit(45);
        $grid->column('robots', trans('lavero-admin-seo::seo.robots'))->display(function ($robots) {
            $val = trim((string) $robots);
            if ($val === '') {
                return '<span class="text-muted">—</span>';
            }
            $color = str_contains(strtolower($val), 'noindex') ? 'danger' : 'success';

            return "<span class=\"badge bg-{$color}\">" . e($val) . '</span>';
        });
        $grid->column('priority', trans('lavero-admin-seo::seo.priority'))->sortable();
        $grid->column('is_active', trans('lavero-admin-seo::seo.is_active'))->switch();

        $grid->filter(function (Grid\Filter $filter) {
            $filter->disableIdFilter();
            $filter->like('url_pattern', trans('lavero-admin-seo::seo.url_pattern'));
            $filter->like('title', trans('lavero-admin-seo::seo.meta_page_title'));
            $filter->equal('match_type', trans('lavero-admin-seo::seo.match_type'))->select([
                SeoMeta::MATCH_EXACT    => trans('lavero-admin-seo::seo.match_exact'),
                SeoMeta::MATCH_WILDCARD => trans('lavero-admin-seo::seo.match_wildcard'),
            ]);
            $filter->equal('is_active', trans('lavero-admin-seo::seo.is_active'))->select([
                1 => trans('lavero-admin-seo::seo.yes'),
                0 => trans('lavero-admin-seo::seo.no'),
            ]);
        });

        return $grid;
    }

    protected function detail($id): Show
    {
        $show = new Show(SeoMeta::findOrFail($id));

        $show->field('id', __('admin.id'));
        $show->field('url_pattern', trans('lavero-admin-seo::seo.url_pattern'));
        $show->field('match_type', trans('lavero-admin-seo::seo.match_type'));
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
        $show->field('priority', trans('lavero-admin-seo::seo.priority'));
        $show->field('is_active', trans('lavero-admin-seo::seo.is_active'));
        $show->field('created_at');
        $show->field('updated_at');

        return $show;
    }

    protected function form(): Form
    {
        $form = new Form(new SeoMeta());

        $form->text('url_pattern', trans('lavero-admin-seo::seo.url_pattern'))
            ->rules('required')
            ->placeholder('/about or /catalog/*')
            ->help(trans('lavero-admin-seo::seo.url_pattern_help'));

        $form->select('match_type', trans('lavero-admin-seo::seo.match_type'))->options([
            SeoMeta::MATCH_EXACT    => trans('lavero-admin-seo::seo.match_exact'),
            SeoMeta::MATCH_WILDCARD => trans('lavero-admin-seo::seo.match_wildcard'),
        ])->default(SeoMeta::MATCH_EXACT);

        $form->text('title', trans('lavero-admin-seo::seo.meta_page_title'))
            ->help(trans('lavero-admin-seo::seo.title_length_help'));
        $form->switch('raw_title', trans('lavero-admin-seo::seo.raw_title'))->default(0);

        $form->textarea('description', trans('lavero-admin-seo::seo.meta_description'))
            ->rows(3)
            ->help(trans('lavero-admin-seo::seo.desc_length_help'));

        $form->text('keywords', trans('lavero-admin-seo::seo.meta_keywords'));

        $form->select('robots', trans('lavero-admin-seo::seo.robots'))->options([
            ''                 => trans('lavero-admin-seo::seo.inherit_default'),
            'index, follow'    => 'index, follow',
            'noindex, follow'  => 'noindex, follow',
            'index, nofollow'  => 'index, nofollow',
            'noindex, nofollow'=> 'noindex, nofollow',
        ])->default('');

        $form->text('canonical_url', trans('lavero-admin-seo::seo.canonical_url'))
            ->placeholder('https://example.com/page');

        $form->html($this->renderSerpPreviewWidget(), trans('lavero-admin-seo::seo.serp_preview'));

        $form->divider('OpenGraph & Schema');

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

        $form->textarea('schema_json', 'JSON-LD')
            ->rows(4)
            ->placeholder('{"@context": "https://schema.org", "@type": "WebPage"}')
            ->help(trans('lavero-admin-seo::seo.schema_json_help'));

        $form->number('priority', trans('lavero-admin-seo::seo.priority'))->default(0);
        $form->switch('is_active', trans('lavero-admin-seo::seo.is_active'))->default(1);

        $form->saving(function (Form $form) {
            $matchType = (string) request()->input('match_type', SeoMeta::MATCH_EXACT);
            $rawPattern = (string) request()->input('url_pattern', '');
            $normalizedPattern = SeoRedirect::normalizePath($rawPattern, $matchType);
            $ignoreId = $form->model()->exists ? (int) $form->model()->getKey() : null;

            $duplicate = SeoMeta::where('url_pattern', $normalizedPattern)
                ->when($ignoreId !== null, static fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists();
            if ($duplicate) {
                return back()->withInput()->withErrors(new MessageBag([
                    'url_pattern' => trans('lavero-admin-seo::seo.duplicate_url_pattern'),
                ]));
            }

            $schema = trim((string) request()->input('schema_json', ''));
            if ($schema !== '') {
                json_decode($schema, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $errors = new MessageBag([
                        'schema_json' => trans('lavero-admin-seo::seo.invalid_json_ld'),
                    ]);

                    return back()->withInput()->withErrors($errors);
                }
            }
        });

        return $form;
    }

    protected function renderSerpPreviewWidget(): string
    {
        $siteUrl = rtrim(SeoSetting::getValue('canonical_base', url('/')), '/');
        $siteName = SeoSetting::getValue('site_name', config('app.name', 'Site'));
        $separator = SeoSetting::getValue('title_separator', '—');
        $defaultTitle = SeoSetting::getValue('default_title', $siteName);
        $defaultDesc = SeoSetting::getValue('default_description', '');

        return view('lavero-admin-seo::partials.serp-preview', [
            'siteUrl'      => $siteUrl,
            'siteName'     => $siteName,
            'separator'    => $separator,
            'defaultTitle' => $defaultTitle,
            'defaultDesc'  => $defaultDesc,
        ])->render();
    }
}
