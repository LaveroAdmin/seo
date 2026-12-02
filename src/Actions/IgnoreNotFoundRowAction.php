<?php

namespace LaveroAdmin\Admin\Seo\Actions;

use Illuminate\Database\Eloquent\Model;
use LaveroAdmin\Admin\Actions\Response;
use LaveroAdmin\Admin\Actions\RowAction;
use LaveroAdmin\Admin\Seo\Models\SeoRedirect;
use LaveroAdmin\Admin\Seo\Models\SeoSetting;

class IgnoreNotFoundRowAction extends RowAction
{
    public function getIcon()
    {
        return '<i class="icon-eye-slash text-secondary"></i>';
    }

    public function name()
    {
        return trans('lavero-admin-seo::seo.ignore_404_path');
    }

    public function handle(Model $model): Response
    {
        $path = SeoRedirect::normalizePath((string) $model->path);
        $raw = SeoSetting::getValue('monitor_404_ignore_paths', '');
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: [])));

        if (!in_array($path, $lines, true)) {
            $lines[] = $path;
            SeoSetting::setMany(['monitor_404_ignore_paths' => implode("\n", $lines)]);
        }

        $model->delete();

        return $this->response()->success(trans('lavero-admin-seo::seo.ignored_404_path', ['path' => $path]))->refresh();
    }
}
