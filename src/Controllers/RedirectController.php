<?php

namespace LaveroAdmin\Admin\Seo\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\MessageBag;
use LaveroAdmin\Admin\Controllers\AdminController;
use LaveroAdmin\Admin\Form;
use LaveroAdmin\Admin\Grid;
use LaveroAdmin\Admin\Seo\Models\SeoNotFoundLog;
use LaveroAdmin\Admin\Seo\Models\SeoRedirect;
use LaveroAdmin\Admin\Seo\Services\SlugRedirectService;
use LaveroAdmin\Admin\Show;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RedirectController extends AdminController
{
    protected function title()
    {
        return trans('lavero-admin-seo::seo.redirects');
    }

    protected function grid(): Grid
    {
        $grid = new Grid(new SeoRedirect());
        $grid->model()->orderBy('id', 'desc');

        $grid->column('id', __('admin.id'))->sortable();
        $grid->column('source_path', trans('lavero-admin-seo::seo.source_path'))->label('default')->sortable();
        $grid->column('match_type', trans('lavero-admin-seo::seo.match_type'))->using([
            SeoRedirect::MATCH_EXACT    => trans('lavero-admin-seo::seo.match_exact'),
            SeoRedirect::MATCH_WILDCARD => trans('lavero-admin-seo::seo.match_wildcard'),
            SeoRedirect::MATCH_REGEX    => trans('lavero-admin-seo::seo.match_regex'),
        ])->label([
            SeoRedirect::MATCH_EXACT    => 'default',
            SeoRedirect::MATCH_WILDCARD => 'warning',
            SeoRedirect::MATCH_REGEX    => 'info',
        ]);
        $grid->column('target_url', trans('lavero-admin-seo::seo.target_url'));
        $grid->column('status_code', trans('lavero-admin-seo::seo.status_code'))->using([
            301 => '301 Permanent',
            302 => '302 Temporary',
            307 => '307 Temporary',
            308 => '308 Permanent',
            410 => '410 Gone',
        ])->label([
            301 => 'success',
            302 => 'info',
            307 => 'info',
            308 => 'success',
            410 => 'danger',
        ]);
        $grid->column('preserve_query', trans('lavero-admin-seo::seo.preserve_query'))->switch();
        $grid->column('is_active', trans('lavero-admin-seo::seo.is_active'))->switch();
        $grid->column('hits', trans('lavero-admin-seo::seo.hits'))->sortable();
        $grid->column('last_hit_at', trans('lavero-admin-seo::seo.last_hit_at'))->sortable();

        $grid->tools(function (Grid\Tools $tools) {
            $tools->append(view('lavero-admin-seo::partials.redirect-tools')->render());
        });

        $grid->filter(function (Grid\Filter $filter) {
            $filter->disableIdFilter();
            $filter->like('source_path', trans('lavero-admin-seo::seo.source_path'));
            $filter->like('target_url', trans('lavero-admin-seo::seo.target_url'));
            $filter->equal('match_type', trans('lavero-admin-seo::seo.match_type'))->select([
                SeoRedirect::MATCH_EXACT    => trans('lavero-admin-seo::seo.match_exact'),
                SeoRedirect::MATCH_WILDCARD => trans('lavero-admin-seo::seo.match_wildcard'),
                SeoRedirect::MATCH_REGEX    => trans('lavero-admin-seo::seo.match_regex'),
            ]);
            $filter->equal('status_code', trans('lavero-admin-seo::seo.status_code'))->select([
                301 => '301',
                302 => '302',
                307 => '307',
                308 => '308',
                410 => '410',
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
        $show = new Show(SeoRedirect::findOrFail($id));

        $show->field('id', __('admin.id'));
        $show->field('source_path', trans('lavero-admin-seo::seo.source_path'));
        $show->field('match_type', trans('lavero-admin-seo::seo.match_type'));
        $show->field('target_url', trans('lavero-admin-seo::seo.target_url'));
        $show->field('status_code', trans('lavero-admin-seo::seo.status_code'));
        $show->field('preserve_query', trans('lavero-admin-seo::seo.preserve_query'));
        $show->field('is_active', trans('lavero-admin-seo::seo.is_active'));
        $show->field('hits', trans('lavero-admin-seo::seo.hits'));
        $show->field('last_hit_at', trans('lavero-admin-seo::seo.last_hit_at'));
        $show->field('note', trans('lavero-admin-seo::seo.note'));
        $show->field('created_at');
        $show->field('updated_at');

        return $show;
    }

    protected function form(): Form
    {
        $form = new Form(new SeoRedirect());

        $prefillSource = (string) request()->query('source_path', '');

        $sourceField = $form->text('source_path', trans('lavero-admin-seo::seo.source_path'))
            ->rules('required')
            ->placeholder('/old-page')
            ->help(trans('lavero-admin-seo::seo.redirect_source_help'));

        if ($prefillSource !== '' && $form->isCreating()) {
            $sourceField->default($prefillSource);
        }

        $form->select('match_type', trans('lavero-admin-seo::seo.match_type'))->options([
            SeoRedirect::MATCH_EXACT    => trans('lavero-admin-seo::seo.match_exact'),
            SeoRedirect::MATCH_WILDCARD => trans('lavero-admin-seo::seo.match_wildcard'),
            SeoRedirect::MATCH_REGEX    => trans('lavero-admin-seo::seo.match_regex'),
        ])->default(SeoRedirect::MATCH_EXACT);

        $form->text('target_url', trans('lavero-admin-seo::seo.target_url'))
            ->placeholder('/new-page')
            ->help(trans('lavero-admin-seo::seo.redirect_target_help'));

        $form->select('status_code', trans('lavero-admin-seo::seo.status_code'))->options([
            301 => '301 Permanent Redirect',
            302 => '302 Temporary Redirect',
            307 => '307 Temporary Redirect',
            308 => '308 Permanent Redirect',
            410 => '410 Gone (No target needed)',
        ])->default(301);

        $form->switch('preserve_query', trans('lavero-admin-seo::seo.preserve_query'))->default(1);
        $form->switch('is_active', trans('lavero-admin-seo::seo.is_active'))->default(1);
        $form->text('note', trans('lavero-admin-seo::seo.note'));

        $form->saving(function (Form $form) {
            $status = (int) request()->input('status_code', 301);
            $matchType = (string) request()->input('match_type', SeoRedirect::MATCH_EXACT);
            $source = (string) request()->input('source_path', '');
            $target = trim((string) request()->input('target_url', ''));

            if ($status !== 410 && $target === '') {
                return back()->withInput()->withErrors(new MessageBag([
                    'target_url' => trans('lavero-admin-seo::seo.target_required'),
                ]));
            }

            if ($matchType === SeoRedirect::MATCH_REGEX && !SeoRedirect::isValidRegex($source)) {
                return back()->withInput()->withErrors(new MessageBag([
                    'source_path' => trans('lavero-admin-seo::seo.invalid_regex'),
                ]));
            }

            $ignoreId = $form->model()->exists ? (int) $form->model()->getKey() : null;
            $normalizedSource = SeoRedirect::normalizePath($source, $matchType);
            $duplicateExists = SeoRedirect::where('source_path', $normalizedSource)
                ->when($ignoreId !== null, static fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists();
            if ($duplicateExists) {
                return back()->withInput()->withErrors(new MessageBag([
                    'source_path' => trans('lavero-admin-seo::seo.duplicate_source_path'),
                ]));
            }

            if ($status !== 410 && SeoRedirect::wouldCreateLoop($source, $target, $matchType, $ignoreId)) {
                return back()->withInput()->withErrors(new MessageBag([
                    'target_url' => trans('lavero-admin-seo::seo.redirect_loop_detected'),
                ]));
            }
        });

        $form->saved(function (Form $form) {
            $redirect = $form->model();
            if (!$redirect instanceof SeoRedirect || !$redirect->exists) {
                return;
            }

            try {
                if ($redirect->match_type === SeoRedirect::MATCH_EXACT && $redirect->source_path !== '') {
                    SeoNotFoundLog::where('path', $redirect->source_path)
                        ->where('is_resolved', false)
                        ->update([
                            'is_resolved' => true,
                            'redirect_id' => $redirect->id,
                        ]);
                }
            } catch (\Throwable) {
            }
        });

        return $form;
    }

    /**
     * Export all redirect rules as a CSV file.
     */
    public function export(): StreamedResponse
    {
        $filename = 'seo-redirects-' . date('Y-m-d') . '.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }

            fputcsv($out, ['source_path', 'target_url', 'match_type', 'status_code', 'preserve_query', 'is_active', 'note']);

            foreach (SeoRedirect::orderBy('id')->cursor() as $row) {
                fputcsv($out, [
                    $row->source_path,
                    $row->target_url,
                    $row->match_type ?: SeoRedirect::MATCH_EXACT,
                    $row->status_code,
                    $row->preserve_query ? 1 : 0,
                    $row->is_active ? 1 : 0,
                    $row->note,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Import redirect rules from an uploaded CSV file.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'rb');
        if ($handle === false) {
            admin_toastr(trans('lavero-admin-seo::seo.import_failed'), 'error');

            return redirect()->route('seo.redirects.index');
        }

        $imported = 0;
        $skipped = 0;
        $rowIndex = 0;

        while (($cols = fgetcsv($handle)) !== false) {
            $rowIndex++;
            if (empty($cols) || count($cols) < 1) {
                continue;
            }

            $source = trim((string) ($cols[0] ?? ''));
            if ($source === '' || ($rowIndex === 1 && strtolower($source) === 'source_path')) {
                continue;
            }

            $target = trim((string) ($cols[1] ?? ''));
            $matchType = in_array($cols[2] ?? '', [SeoRedirect::MATCH_EXACT, SeoRedirect::MATCH_WILDCARD, SeoRedirect::MATCH_REGEX], true)
                ? (string) $cols[2]
                : SeoRedirect::MATCH_EXACT;
            $status = in_array((int) ($cols[3] ?? 301), [301, 302, 307, 308, 410], true)
                ? (int) $cols[3]
                : 301;
            $preserveQuery = isset($cols[4]) ? ((int) $cols[4] !== 0) : true;
            $isActive = isset($cols[5]) ? ((int) $cols[5] !== 0) : true;
            $note = isset($cols[6]) ? mb_substr(trim((string) $cols[6]), 0, 255) : null;

            if ($status !== 410 && $target === '') {
                $skipped++;
                continue;
            }
            if ($matchType === SeoRedirect::MATCH_REGEX && !SeoRedirect::isValidRegex($source)) {
                $skipped++;
                continue;
            }
            if ($status !== 410 && SeoRedirect::wouldCreateLoop($source, $target, $matchType)) {
                $skipped++;
                continue;
            }

            $normalizedSource = SeoRedirect::normalizePath($source, $matchType);
            SeoRedirect::updateOrCreate(
                ['source_path' => $normalizedSource],
                [
                    'target_url'     => $target ?: null,
                    'match_type'     => $matchType,
                    'status_code'    => $status,
                    'preserve_query' => $preserveQuery,
                    'is_active'      => $isActive,
                    'note'           => $note ?: null,
                ]
            );
            $imported++;
        }

        fclose($handle);
        SeoRedirect::flushCache();

        admin_toastr(trans('lavero-admin-seo::seo.import_done', [
            'imported' => $imported,
            'skipped'  => $skipped,
        ]), 'success');

        return redirect()->route('seo.redirects.index');
    }

    public function toggleSlugAuto(Request $request): RedirectResponse
    {
        $enabled = $request->boolean('enabled', !SlugRedirectService::isEnabled());
        SlugRedirectService::setEnabled($enabled);

        admin_toastr(
            trans($enabled ? 'lavero-admin-seo::seo.auto_slug_redirects_enabled' : 'lavero-admin-seo::seo.auto_slug_redirects_disabled'),
            'success'
        );

        return redirect()->route('seo.redirects.index');
    }
}
