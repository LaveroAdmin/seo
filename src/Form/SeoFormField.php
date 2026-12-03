<?php

namespace LaveroAdmin\Admin\Seo\Form;

use Illuminate\Support\MessageBag;
use LaveroAdmin\Admin\Form;
use LaveroAdmin\Admin\Form\Field;
use LaveroAdmin\Admin\Seo\Models\SeoField;
use LaveroAdmin\Admin\Seo\Models\SeoModelMeta;
use LaveroAdmin\Admin\Seo\Models\SeoSetting;

class SeoFormField extends Field
{
    public const INPUT_KEY = '_lavero_seo';

    protected bool $hooksRegistered = false;

    protected string $section = 'all';

    /**
     * Track forms that already have SEO saving/saved hooks attached.
     *
     * @var array<int, bool>
     */
    protected static array $registeredForms = [];

    public function __construct($column = '', $arguments = [])
    {
        $label = trim((string) $column) !== '' ? (string) $column : trans('lavero-admin-seo::seo.seo_section_title');

        parent::__construct(self::INPUT_KEY, [$label]);
        $this->label = $label;
    }

    public function section(string $section): self
    {
        $this->section = $section;

        return $this;
    }

    public function setForm(?Form $form = null)
    {
        parent::setForm($form);

        if ($form !== null && !$this->hooksRegistered) {
            $this->hooksRegistered = true;
            $formId = spl_object_id($form);
            if (!isset(static::$registeredForms[$formId])) {
                static::$registeredForms[$formId] = true;
                $form->ignore(self::INPUT_KEY);

                $form->saving(function () {
                $input = request()->input(self::INPUT_KEY, []);
                if (!is_array($input)) {
                    return null;
                }

                $schema = trim((string) ($input['schema_json'] ?? ''));
                if ($schema !== '') {
                    json_decode($schema, true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        return back()->withInput()->withErrors(new MessageBag([
                            self::INPUT_KEY . '.schema_json' => trans('lavero-admin-seo::seo.invalid_json_ld'),
                        ]));
                    }
                }

                return null;
            });

            $form->saved(function (Form $savedForm) {
                $model = $savedForm->model();
                if (!$model || !$model->exists) {
                    return;
                }

                $input = request()->input(self::INPUT_KEY);
                if (is_array($input)) {
                    $uploaded = request()->file(self::INPUT_KEY . '.og_image_file');
                    if ($uploaded && $uploaded->isValid()) {
                        $disk = config('admin.upload.disk', 'public');
                        $dir = trim((string) config('admin.upload.directory.image', 'images'), '/') . '/seo';
                        $storedPath = $uploaded->store($dir, $disk);
                        if (is_string($storedPath) && $storedPath !== '') {
                            $input['og_image'] = $storedPath;
                        }
                    } elseif (!empty($input['og_image_clear'])) {
                        $input['og_image'] = '';
                    }

                    SeoModelMeta::saveForModel($model, $input);
                }
            });
            }
        }

        return $this;
    }

    public function render()
    {
        if (!$this->shouldRender()) {
            return '';
        }

        $model = $this->form ? $this->form->model() : null;
        $modelClass = $model ? get_class($model) : null;
        $existing = $model ? SeoModelMeta::forModel($model) : null;
        $old = old(self::INPUT_KEY);

        $values = [
            'title'               => $old['title'] ?? ($existing->title ?? ''),
            'raw_title'           => isset($old['raw_title']) ? (bool) $old['raw_title'] : (bool) ($existing->raw_title ?? false),
            'description'         => $old['description'] ?? ($existing->description ?? ''),
            'keywords'            => $old['keywords'] ?? ($existing->keywords ?? ''),
            'robots'              => $old['robots'] ?? ($existing->robots ?? ''),
            'canonical_url'       => $old['canonical_url'] ?? ($existing->canonical_url ?? ''),
            'og_title'            => $old['og_title'] ?? ($existing->og_title ?? ''),
            'og_description'      => $old['og_description'] ?? ($existing->og_description ?? ''),
            'og_image'            => $old['og_image'] ?? ($existing->og_image ?? ''),
            'og_type'             => $old['og_type'] ?? ($existing->og_type ?? ''),
            'twitter_card'        => $old['twitter_card'] ?? ($existing->twitter_card ?? ''),
            'twitter_title'       => $old['twitter_title'] ?? ($existing->twitter_title ?? ''),
            'twitter_description' => $old['twitter_description'] ?? ($existing->twitter_description ?? ''),
            'schema_json'         => $old['schema_json'] ?? ($existing->schema_json ?? ''),
            'sitemap_include'     => isset($old['sitemap_include']) ? (bool) $old['sitemap_include'] : ($existing ? (bool) $existing->sitemap_include : true),
            'sitemap_changefreq'  => $old['sitemap_changefreq'] ?? ($existing->sitemap_changefreq ?? 'weekly'),
            'sitemap_priority'    => (string) ($old['sitemap_priority'] ?? ($existing ? number_format((float) $existing->sitemap_priority, 1, '.', '') : '0.7')),
            'extra'               => is_array($old['extra'] ?? null) ? $old['extra'] : (is_array($existing?->extra) ? $existing->extra : []),
        ];

        return view('lavero-admin-seo::partials.model-seo-field', [
            'inputKey'     => self::INPUT_KEY,
            'uid'          => 'seo-field-' . substr(md5((string) ($modelClass ?? '') . ':' . ($model?->getKey() ?? 'new') . ':' . $this->section), 0, 8),
            'section'      => $this->section,
            'sectionLabel' => $this->label,
            'values'       => $values,
            'customFields' => SeoField::getForModel($modelClass),
            'siteUrl'      => rtrim(SeoSetting::getValue('canonical_base', url('/')), '/'),
            'siteName'     => SeoSetting::getValue('site_name', config('app.name', 'Site')),
            'separator'    => SeoSetting::getValue('title_separator', '—'),
        ])->render();
    }
}
