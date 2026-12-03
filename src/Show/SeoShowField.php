<?php

namespace LaveroAdmin\Admin\Seo\Show;

use Illuminate\Database\Eloquent\Model;
use LaveroAdmin\Admin\Seo\Models\SeoField;
use LaveroAdmin\Admin\Seo\Models\SeoModelMeta;
use LaveroAdmin\Admin\Show\AbstractField;

class SeoShowField extends AbstractField
{
    public $escape = false;

    public $border = false;

    public function render($arg = '')
    {
        $model = $this->model;
        if (!$model instanceof Model || !$model->exists) {
            return '<span class="text-muted">—</span>';
        }

        $meta = SeoModelMeta::forModel($model);
        if (!$meta) {
            return '<span class="badge bg-light text-muted border">' . e(trans('lavero-admin-seo::seo.seo_empty')) . '</span>';
        }

        $rows = [
            trans('lavero-admin-seo::seo.meta_page_title') => $meta->title,
            trans('lavero-admin-seo::seo.meta_description') => $meta->description,
            trans('lavero-admin-seo::seo.meta_keywords') => $meta->keywords,
            trans('lavero-admin-seo::seo.robots') => $meta->robots,
            trans('lavero-admin-seo::seo.canonical_url') => $meta->canonical_url,
            'og:title' => $meta->og_title,
            'og:description' => $meta->og_description,
            'og:image' => $meta->og_image,
            'Sitemap' => ($meta->sitemap_include ? trans('lavero-admin-seo::seo.enabled') : trans('lavero-admin-seo::seo.disabled'))
                . ' (' . $meta->sitemap_changefreq . ', ' . number_format((float) $meta->sitemap_priority, 1, '.', '') . ')',
        ];

        $extra = is_array($meta->extra) ? $meta->extra : [];
        foreach (SeoField::getForModel(get_class($model)) as $cf) {
            $key = (string) ($cf['key'] ?? '');
            if ($key !== '' && array_key_exists($key, $extra) && $extra[$key] !== '' && $extra[$key] !== null) {
                $val = is_bool($extra[$key]) ? ($extra[$key] ? trans('lavero-admin-seo::seo.yes') : trans('lavero-admin-seo::seo.no')) : (string) $extra[$key];
                $rows[(string) ($cf['label'] ?: $key)] = $val;
            }
        }

        $html = '<div class="border rounded p-3" style="background-color: var(--code-bg, #f8fafc);">';
        $html .= '<table class="table table-sm table-borderless mb-0">';
        foreach ($rows as $label => $value) {
            $valStr = trim((string) ($value ?? ''));
            if ($valStr === '') {
                continue;
            }
            $html .= '<tr><th class="text-muted fw-semibold" style="width: 190px;">' . e($label) . '</th><td>' . e($valStr) . '</td></tr>';
        }
        $html .= '</table></div>';

        return $html;
    }
}
