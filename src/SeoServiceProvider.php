<?php

namespace LaveroAdmin\Admin\Seo;

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use LaveroAdmin\Admin\Admin;
use LaveroAdmin\Admin\Form;
use LaveroAdmin\Admin\Grid;
use LaveroAdmin\Admin\Seo\Controllers\PublicSitemapController;
use LaveroAdmin\Admin\Seo\Form\SeoFormField;
use LaveroAdmin\Admin\Seo\Show\SeoShowField;
use LaveroAdmin\Admin\Show;
use LaveroAdmin\Admin\Seo\Middleware\RedirectMiddleware;
use LaveroAdmin\Admin\Seo\Middleware\SeoMiddleware;
use LaveroAdmin\Admin\Seo\Services\SeoManager;
use LaveroAdmin\Admin\Seo\Services\SitemapBuilder;

class SeoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('lavero.seo', static fn () => new SeoManager());
        $this->app->alias('lavero.seo', SeoManager::class);
        $this->app->singleton(SitemapBuilder::class, static fn () => new SitemapBuilder());
    }

    /**
     * Bootstrap the SEO extension services.
     *
     * @return void
     */
    public function boot(): void
    {
        $this->loadUnpublishedMigrations(__DIR__ . '/../database/migrations');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'lavero-admin-seo');
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'lavero-admin-seo');

        $this->registerPublishing();

        Seo::boot();

        $this->registerPublicSitemapRoutes();
        $this->registerMiddlewareAliases();
        $this->registerGlobalMiddlewareAndEvents();
        $this->registerBladeDirectives();
        $this->registerFormField();
    }

    /**
     * Register publishable resources for safe customization.
     *
     * @return void
     */
    protected function registerPublishing(): void
    {
        $langPath = function_exists('lang_path')
            ? lang_path('vendor/lavero-admin-seo')
            : resource_path('lang/vendor/lavero-admin-seo');

        $this->publishes([
            __DIR__ . '/../resources/views' => resource_path('views/vendor/lavero-admin-seo'),
        ], 'lavero-admin-seo-views');

        $this->publishes([
            __DIR__ . '/../resources/lang' => $langPath,
        ], 'lavero-admin-seo-lang');

        $this->publishes([
            __DIR__ . '/../database/migrations' => database_path('migrations'),
        ], 'lavero-admin-seo-migrations');
    }

    /**
     * Register package migrations that have not been published to the application.
     *
     * @param string $directory Absolute path to the package migrations directory.
     *
     * @return void
     */
    protected function loadUnpublishedMigrations(string $directory): void
    {
        $this->callAfterResolving('migrator', static function ($migrator) use ($directory): void {
            foreach (glob($directory . '/*.php') ?: [] as $file) {
                if (!file_exists(database_path('migrations/' . basename($file)))) {
                    $migrator->path($file);
                }
            }
        });
    }

    protected function registerFormField(): void
    {
        if (!Seo::enabled()) {
            return;
        }

        Admin::booting(static function (): void {
            Form::extend('seo', SeoFormField::class);
            Show::extend('seo', SeoShowField::class);
            Grid::macro('seo', function (?string $label = null) {
                /** @var Grid $this */
                return Seo::attachGrid($this, $label);
            });
        });
    }

    protected function registerPublicSitemapRoutes(): void
    {
        if (!$this->app->bound('router') || $this->app->routesAreCached()) {
            return;
        }

        Route::middleware('web')->group(function () {
            Route::get('sitemap.xml', [PublicSitemapController::class, 'index'])
                ->name('seo.public.sitemap');

            Route::get('sitemap-{page}.xml', [PublicSitemapController::class, 'page'])
                ->whereNumber('page')
                ->name('seo.public.sitemap.page');
        });
    }

    protected function registerMiddlewareAliases(): void
    {
        if (!$this->app->bound('router')) {
            return;
        }

        $router = $this->app['router'];
        $router->aliasMiddleware('seo', SeoMiddleware::class);
        $router->aliasMiddleware('seo.redirects', RedirectMiddleware::class);
    }

    protected function registerGlobalMiddlewareAndEvents(): void
    {
        if (!Seo::enabled()) {
            return;
        }

        if (config('admin.extensions.seo.auto_middleware', true) && $this->app->bound(HttpKernel::class)) {
            $kernel = $this->app->make(HttpKernel::class);
            if (method_exists($kernel, 'pushMiddleware')) {
                $kernel->pushMiddleware(SeoMiddleware::class);
            }
        }

        if (config('admin.extensions.seo.monitor_404', true)) {
            Event::listen(RequestHandled::class, static function (RequestHandled $event): void {
                SeoMiddleware::recordNotFoundIfNeeded($event->request, $event->response);
            });
        }
    }

    protected function registerBladeDirectives(): void
    {
        if (!$this->app->bound('blade.compiler')) {
            return;
        }

        Blade::directive('seoMeta', static function () {
            return "<?php echo app('lavero.seo')->render(); ?>";
        });
    }
}
