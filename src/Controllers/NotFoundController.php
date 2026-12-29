<?php

namespace LaveroAdmin\Admin\Seo\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Schema;
use LaveroAdmin\Admin\Facades\Admin;
use LaveroAdmin\Admin\Grid;
use LaveroAdmin\Admin\Layout\Content;
use LaveroAdmin\Admin\Seo\Actions\IgnoreNotFoundRowAction;
use LaveroAdmin\Admin\Seo\Actions\ResolveNotFoundRowAction;
use LaveroAdmin\Admin\Seo\Models\SeoNotFoundLog;
use LaveroAdmin\Admin\Seo\Models\SeoSetting;

class NotFoundController extends Controller
{
    public function index(Content $content): Content
    {
        return Admin::content(function (Content $content) {
            $content->header(trans('lavero-admin-seo::seo.not_found_title'));
            $content->description(trans('lavero-admin-seo::seo.not_found_desc'));

            $openCount = 0;
            $totalHits = 0;
            try {
                $conn = config('admin.database.connection') ?: config('database.default');
                if (Schema::connection($conn)->hasTable((new SeoNotFoundLog())->getTable())) {
                    $openCount = SeoNotFoundLog::where('is_resolved', false)->count();
                    $totalHits = (int) SeoNotFoundLog::sum('hits');
                }
            } catch (\Throwable) {
            }

            $content->row(view('lavero-admin-seo::partials.not-found-header', [
                'monitorEnabled' => SeoSetting::getBool('monitor_404_enabled', true),
                'ignoreAssets'   => SeoSetting::getBool('monitor_404_ignore_assets', true),
                'openCount'      => $openCount,
                'totalHits'      => $totalHits,
            ])->render());

            $grid = new Grid(new SeoNotFoundLog());
            $grid->model()->orderByDesc('last_seen_at')->orderByDesc('id');
            $grid->disableCreateButton();

            $grid->column('id', __('admin.id'))->sortable();
            $grid->column('path', trans('lavero-admin-seo::seo.source_path'))->display(function ($path) {
                return '<code class="la-code">' . e((string) $path) . '</code>';
            })->sortable();
            $grid->column('hits', trans('lavero-admin-seo::seo.hits'))->sortable();
            $grid->column('referer', trans('lavero-admin-seo::seo.referer'))->limit(40);
            $grid->column('last_seen_at', trans('lavero-admin-seo::seo.last_seen_at'))->sortable();
            $grid->column('is_resolved', trans('lavero-admin-seo::seo.status'))->display(function ($resolved) {
                if ($resolved) {
                    return '<span class="badge bg-success">' . trans('lavero-admin-seo::seo.resolved') . '</span>';
                }

                return '<span class="badge bg-warning">' . trans('lavero-admin-seo::seo.unresolved') . '</span>';
            })->sortable();

            $grid->column('create_redirect', trans('lavero-admin-seo::seo.quick_action'))->display(function () {
                if ($this->is_resolved && $this->redirect_id) {
                    $url = route('seo.redirects.edit', ['redirect' => $this->redirect_id]);

                    return '<a href="' . e($url) . '" class="btn btn-xs btn-outline-secondary">'
                        . '<i class="icon-directions me-1"></i>' . trans('lavero-admin-seo::seo.view_redirect')
                        . '</a>';
                }

                $url = route('seo.redirects.create', ['source_path' => $this->path]);

                return '<a href="' . e($url) . '" class="btn btn-xs btn-primary">'
                    . '<i class="icon-plus me-1"></i>' . trans('lavero-admin-seo::seo.create_redirect')
                    . '</a>';
            });

            $grid->actions(function (Grid\Displayers\Actions\Actions $actions) {
                $actions->disableEdit();
                $actions->disableView();
                $actions->add(new ResolveNotFoundRowAction());
                $actions->add(new IgnoreNotFoundRowAction());
            });

            $grid->tools(function (Grid\Tools $tools) {
                $clearResolvedUrl = route('seo.404.clear', ['scope' => 'resolved']);
                $clearAllUrl = route('seo.404.clear', ['scope' => 'all']);
                $csrf = csrf_token();

                $tools->append(
                    '<form action="' . e($clearResolvedUrl) . '" method="POST" class="d-inline" pjax-container>'
                    . '<input type="hidden" name="_token" value="' . e($csrf) . '">'
                    . '<button type="submit" class="btn btn-sm btn-outline-secondary">'
                    . '<i class="icon-check me-1"></i>' . e(trans('lavero-admin-seo::seo.clear_resolved'))
                    . '</button></form> '
                    . '<form action="' . e($clearAllUrl) . '" method="POST" class="d-inline" pjax-container>'
                    . '<input type="hidden" name="_token" value="' . e($csrf) . '">'
                    . '<button type="submit" class="btn btn-sm btn-outline-danger">'
                    . '<i class="icon-trash me-1"></i>' . e(trans('lavero-admin-seo::seo.clear_all_404'))
                    . '</button></form>'
                );
            });

            $grid->filter(function (Grid\Filter $filter) {
                $filter->disableIdFilter();
                $filter->like('path', trans('lavero-admin-seo::seo.source_path'));
                $filter->equal('is_resolved', trans('lavero-admin-seo::seo.status'))->select([
                    0 => trans('lavero-admin-seo::seo.unresolved'),
                    1 => trans('lavero-admin-seo::seo.resolved'),
                ]);
            });

            $content->row($grid);
        });
    }

    public function destroy($id)
    {
        $ids = array_values(array_filter(array_map('intval', explode(',', (string) $id)), static fn (int $v) => $v > 0));
        if (!empty($ids)) {
            SeoNotFoundLog::whereIn('id', $ids)->delete();
        }

        return response()->json([
            'status'  => true,
            'message' => trans('admin.delete_succeeded'),
        ]);
    }

    public function clear(Request $request): RedirectResponse
    {
        $scope = (string) $request->input('scope', 'resolved');

        try {
            $conn = config('admin.database.connection') ?: config('database.default');
            if (Schema::connection($conn)->hasTable((new SeoNotFoundLog())->getTable())) {
                if ($scope === 'all') {
                    SeoNotFoundLog::query()->delete();
                } else {
                    SeoNotFoundLog::where('is_resolved', true)->delete();
                }
            }
        } catch (\Throwable) {
        }

        admin_toastr(trans('lavero-admin-seo::seo.not_found_cleared'), 'success');

        return redirect()->route('seo.404');
    }
}
