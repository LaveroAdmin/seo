<?php

namespace LaveroAdmin\Admin\Seo\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use LaveroAdmin\Admin\Facades\Admin;
use LaveroAdmin\Admin\Layout\Content;
use LaveroAdmin\Admin\Seo\Models\SeoSetting;

class SettingsController extends Controller
{
    public function index(): Content
    {
        return Admin::content(function (Content $content) {
            $content->header(trans('lavero-admin-seo::seo.settings_title'));
            $content->description(trans('lavero-admin-seo::seo.settings_desc'));

            $content->body(view('lavero-admin-seo::settings', [
                'settings' => SeoSetting::allCached(),
            ])->render());
        });
    }

    public function save(Request $request): RedirectResponse
    {
        $boolKeys = [
            'auto_canonical',
            'auto_inject_meta',
            'org_schema_enabled',
            'person_schema_enabled',
            'website_schema_enabled',
            'monitor_404_enabled',
            'monitor_404_ignore_assets',
            'sitemap_enabled',
            'sitemap_include_home',
            'sitemap_include_meta',
            'sitemap_auto_routes',
        ];

        $textKeys = [
            'site_name',
            'title_separator',
            'title_template',
            'default_title',
            'default_description',
            'default_keywords',
            'default_robots',
            'default_og_image',
            'default_og_type',
            'og_locale',
            'twitter_card',
            'twitter_site',
            'google_verification',
            'yandex_verification',
            'bing_verification',
            'canonical_base',
            'org_name',
            'org_url',
            'org_logo',
            'person_name',
            'person_image',
            'person_description',
            'person_location',
            'person_same_as',
            'website_search_url',
            'monitor_404_ignore_paths',
            'sitemap_exclude_paths',
        ];

        $payload = [];
        foreach ($textKeys as $key) {
            $payload[$key] = trim((string) $request->input($key, ''));
        }
        foreach ($boolKeys as $key) {
            $payload[$key] = $request->boolean($key) ? '1' : '0';
        }

        $disk = (string) config('admin.upload.disk', 'public');
        $dir = trim((string) config('admin.upload.directory.image', 'images'), '/') . '/seo';
        foreach (['default_og_image_file' => 'default_og_image', 'org_logo_file' => 'org_logo', 'person_image_file' => 'person_image'] as $fileInput => $settingKey) {
            $uploaded = $request->file($fileInput);
            if ($uploaded && $uploaded->isValid()) {
                $stored = $uploaded->store($dir, $disk);
                if (is_string($stored) && $stored !== '') {
                    $payload[$settingKey] = $stored;
                }
            }
        }

        SeoSetting::setMany($payload);
        admin_toastr(trans('lavero-admin-seo::seo.settings_saved'), 'success');

        return redirect()->route('seo.settings');
    }
}
