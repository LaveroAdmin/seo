<?php

namespace LaveroAdmin\Admin\Seo\Controllers;

use LaveroAdmin\Admin\Controllers\AdminController;
use LaveroAdmin\Admin\Form;
use LaveroAdmin\Admin\Grid;
use LaveroAdmin\Admin\Seo\Models\SeoField;
use LaveroAdmin\Admin\Show;

class FieldController extends AdminController
{
    protected function title()
    {
        return trans('lavero-admin-seo::seo.fields_title');
    }

    protected function grid(): Grid
    {
        $grid = new Grid(new SeoField());
        $grid->model()->orderBy('sort_order')->orderBy('id');

        $grid->column('id', __('admin.id'))->sortable();
        $grid->column('key', trans('lavero-admin-seo::seo.field_key'))->label('default')->sortable();
        $grid->column('label', trans('lavero-admin-seo::seo.field_label'));
        $grid->column('field_type', trans('lavero-admin-seo::seo.field_type'))->label('info');
        $grid->column('meta_tag_name', trans('lavero-admin-seo::seo.meta_tag_output'))->display(function ($name) {
            $type = (string) ($this->meta_tag_type ?? 'none');
            if ($type === 'none' || trim((string) $name) === '') {
                return '<span class="text-muted">—</span>';
            }

            return '<code class="la-code">' . e($type . ':' . $name) . '</code>';
        });
        $grid->column('applies_to', trans('lavero-admin-seo::seo.applies_to'))->display(function ($val) {
            return trim((string) $val) !== '' ? '<code class="la-code">' . e((string) $val) . '</code>' : '<span class="text-muted">' . e(trans('admin.all')) . '</span>';
        });
        $grid->column('sort_order', trans('lavero-admin-seo::seo.sort_order'))->sortable();
        $grid->column('is_active', trans('lavero-admin-seo::seo.is_active'))->switch();

        $grid->filter(function (Grid\Filter $filter) {
            $filter->disableIdFilter();
            $filter->like('key', trans('lavero-admin-seo::seo.field_key'));
            $filter->like('label', trans('lavero-admin-seo::seo.field_label'));
            $filter->equal('field_type', trans('lavero-admin-seo::seo.field_type'))->select([
                'text'     => 'text',
                'textarea' => 'textarea',
                'select'   => 'select',
                'switch'   => 'switch',
                'url'      => 'url',
                'json'     => 'json',
            ]);
        });

        return $grid;
    }

    protected function detail($id): Show
    {
        $show = new Show(SeoField::findOrFail($id));

        $show->field('id', __('admin.id'));
        $show->field('key', trans('lavero-admin-seo::seo.field_key'));
        $show->field('label', trans('lavero-admin-seo::seo.field_label'));
        $show->field('field_type', trans('lavero-admin-seo::seo.field_type'));
        $show->field('options', trans('lavero-admin-seo::seo.field_options'));
        $show->field('placeholder', trans('lavero-admin-seo::seo.field_placeholder'));
        $show->field('help_text', trans('lavero-admin-seo::seo.field_help_text'));
        $show->field('meta_tag_type', trans('lavero-admin-seo::seo.meta_tag_type'));
        $show->field('meta_tag_name', trans('lavero-admin-seo::seo.meta_tag_name'));
        $show->field('applies_to', trans('lavero-admin-seo::seo.applies_to'));
        $show->field('sort_order', trans('lavero-admin-seo::seo.sort_order'));
        $show->field('is_active', trans('lavero-admin-seo::seo.is_active'));
        $show->field('created_at');
        $show->field('updated_at');

        return $show;
    }

    protected function form(): Form
    {
        $form = new Form(new SeoField());

        $form->text('key', trans('lavero-admin-seo::seo.field_key'))
            ->rules('required|alpha_dash')
            ->placeholder('twitter_title')
            ->help(trans('lavero-admin-seo::seo.field_key_help'));

        $form->text('label', trans('lavero-admin-seo::seo.field_label'))
            ->rules('required')
            ->placeholder('Twitter Title');

        $form->select('field_type', trans('lavero-admin-seo::seo.field_type'))->options([
            'text'     => 'Text input',
            'textarea' => 'Textarea',
            'select'   => 'Select dropdown',
            'switch'   => 'Switch (Boolean)',
            'url'      => 'URL input',
            'json'     => 'JSON textarea',
        ])->default('text');

        $form->textarea('options', trans('lavero-admin-seo::seo.field_options'))
            ->rows(3)
            ->help(trans('lavero-admin-seo::seo.field_options_help'));

        $form->text('placeholder', trans('lavero-admin-seo::seo.field_placeholder'))
            ->resetElementClassName('placeholder', 'seo-field-placeholder');
        $form->text('help_text', trans('lavero-admin-seo::seo.field_help_text'));

        $form->divider(trans('lavero-admin-seo::seo.meta_tag_output'));

        $form->select('meta_tag_type', trans('lavero-admin-seo::seo.meta_tag_type'))->options([
            'none'       => trans('lavero-admin-seo::seo.meta_tag_none'),
            'name'       => '<meta name="..." content="...">',
            'property'   => '<meta property="..." content="...">',
            'http-equiv' => '<meta http-equiv="..." content="...">',
            'link_rel'   => '<link rel="..." href="...">',
        ])->default('none');

        $form->text('meta_tag_name', trans('lavero-admin-seo::seo.meta_tag_name'))
            ->placeholder('author / og:locale / twitter:creator');

        $form->text('applies_to', trans('lavero-admin-seo::seo.applies_to'))
            ->placeholder('Post, Product')
            ->help(trans('lavero-admin-seo::seo.applies_to_help'));

        $form->number('sort_order', trans('lavero-admin-seo::seo.sort_order'))->default(0);
        $form->switch('is_active', trans('lavero-admin-seo::seo.is_active'))->default(1);

        return $form;
    }
}
