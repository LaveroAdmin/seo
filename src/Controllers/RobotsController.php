<?php

namespace LaveroAdmin\Admin\Seo\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use LaveroAdmin\Admin\Facades\Admin;
use LaveroAdmin\Admin\Layout\Content;
use LaveroAdmin\Admin\Seo\Services\RobotsAnalyzer;

class RobotsController extends Controller
{
    public function index(): Content
    {
        return Admin::content(function (Content $content) {
            $content->header('robots.txt');
            $content->description(trans('lavero-admin-seo::seo.robots_desc'));

            $path = public_path('robots.txt');
            $exists = is_file($path);
            $robotsContent = $exists ? (string) @file_get_contents($path) : "User-agent: *\nDisallow:\n";
            $analysis = RobotsAnalyzer::analyze($robotsContent);

            $content->body(view('lavero-admin-seo::robots', [
                'robotsContent' => $robotsContent,
                'robotsPath'    => $path,
                'exists'        => $exists,
                'fileSize'      => $exists ? (int) @filesize($path) : 0,
                'updatedAt'     => $exists ? date('Y-m-d H:i:s', (int) @filemtime($path)) : null,
                'writable'      => $exists ? is_writable($path) : is_writable(dirname($path)),
                'adminPrefix'   => '/' . trim((string) config('admin.route.prefix', 'admin'), '/'),
                'publicUrl'     => url('robots.txt'),
                'sitemapUrl'    => url('sitemap.xml'),
                'analysis'      => $analysis,
            ])->render());
        });
    }

    public function save(Request $request): RedirectResponse
    {
        $path = public_path('robots.txt');
        $body = str_replace("\r\n", "\n", (string) $request->input('content', ''));

        if (@file_put_contents($path, $body) === false) {
            admin_toastr(trans('lavero-admin-seo::seo.robots_write_error'), 'error');
        } else {
            admin_toastr(trans('lavero-admin-seo::seo.robots_saved'), 'success');
        }

        return redirect()->route('seo.robots');
    }
}
