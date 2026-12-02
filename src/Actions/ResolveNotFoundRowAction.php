<?php

namespace LaveroAdmin\Admin\Seo\Actions;

use Illuminate\Database\Eloquent\Model;
use LaveroAdmin\Admin\Actions\Response;
use LaveroAdmin\Admin\Actions\RowAction;

class ResolveNotFoundRowAction extends RowAction
{
    public function getIcon()
    {
        return !empty($this->row->is_resolved)
            ? '<i class="icon-undo text-warning"></i>'
            : '<i class="icon-check text-success"></i>';
    }

    public function name()
    {
        return !empty($this->row->is_resolved)
            ? trans('lavero-admin-seo::seo.mark_unresolved')
            : trans('lavero-admin-seo::seo.mark_resolved');
    }

    public function handle(Model $model): Response
    {
        $model->is_resolved = !$model->is_resolved;
        $model->save();

        $msg = $model->is_resolved
            ? trans('lavero-admin-seo::seo.marked_resolved')
            : trans('lavero-admin-seo::seo.marked_unresolved');

        return $this->response()->success($msg)->refresh();
    }
}
