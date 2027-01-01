# SEO & Redirects for LaveroAdmin

Full SEO suite for Laravel & LaveroAdmin: global and per-URL meta tags (OpenGraph, Twitter Cards, Verification, JSON-LD) with live SERP preview, `sitemap.xml` generator, exact/wildcard/regex redirects with CSV import/export, 404 monitor, `robots.txt` analyzer, and local URL inspector.

## Requirements

- PHP >= 8.1
- `laveroadmin/laveroadmin`: `^1.0`

## Installation

```bash
composer require laveroadmin/seo
php artisan migrate
php artisan admin:import seo
```

`SeoServiceProvider` automatically registers global `SeoMiddleware` and Laravel `RequestHandled` 404 tracking out of the box. If you prefer manual global registration in `bootstrap/app.php` (set `config('admin.extensions.seo.auto_middleware', false)`):

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->append([
        \LaveroAdmin\Admin\Seo\Middleware\SeoMiddleware::class,
    ]);
})
```

## Features

- **SEO Overview & URL Inspector**: KPI counters, health checklist, and local URL diagnostic tester (`SEO -> Overview`)
- **Global & Per-URL Meta Tags**: `<title>`, `description`, `keywords`, `robots`, `canonical`, OpenGraph, Twitter Cards, Google/Yandex/Bing verification, JSON-LD (`Organization` + page schema) and live SERP snippet preview (`@seoMeta` or `seo()`)
- **Advanced Redirects**: `301`/`302`/`307`/`308`/`410` rules (`exact`, `wildcard`, `regex`), query string preservation, loop protection, hit counter, CSV export/import
- **404 Monitor**: Track public missing URLs with noise/bot filtering and 1-click redirect creation
- **Sitemap (`sitemap.xml`)**: Cached XML generator with manual URLs, automatic static GET route discovery (`Auto-fill URLs` & `Auto-routes`), dynamic `Seo::registerModelSitemap(...)` / `Seo::registerSitemapSource(...)` hooks, and automatic `<sitemapindex>` chunking
- **`robots.txt` Visual Builder & Editor**: Visual `User-agent` / `Allow` / `Disallow` / `Sitemap` / `Host` rule builder synchronized with the raw text editor, live syntax diagnostics, and presets
- Full English and Russian localization

## Frontend Usage

### Blade Directive

Add `@seoMeta` inside `<head>` of your public layout:

```blade
<head>
    <meta charset="utf-8">
    @seoMeta
</head>
```

### Runtime API & Polymorphic Model SEO (No Table Alterations)

Attach SEO fields to **any** Eloquent model (`Post`, `Product`, `Portfolio`, `Page`, etc.) without adding columns to its table. All values are stored in `seo_model_meta` (with `extra` JSON for custom fields):

1. In your model, optionally add `HasSeo` (automatically cascades deletes to `seo_model_meta`):

```php
use LaveroAdmin\Admin\Seo\Traits\HasSeo;

class Post extends Model
{
    use HasSeo;
}
```

2. In your `AdminController`, either add the `HasSeoFields` trait to automatically attach SEO to Grid, Detail (`Show`), and Form:

```php
use LaveroAdmin\Admin\Seo\Traits\HasSeoFields;

class PostController extends AdminController
{
    use HasSeoFields;
}
```

Or attach manually where needed:

```php
$grid->seo();                    // SEO status column (title length, noindex, no-sitemap)
$show->field('id', 'SEO')->seo(); // or Seo::attach($show);
$form->seo();                    // SEO tab/fields saved to seo_model_meta
```

Included standard fields in `$form->seo()` and Detail (`Show`) out of the box (stored in `seo_model_meta`), plus any custom dynamic fields from `seo_fields` (`extra` JSON):
- **Meta:** `title`, `raw_title` (skip title template), `description`, `keywords`, `robots`, `canonical_url`
- **OpenGraph, Twitter & Schema:** `og_title`, `og_description`, `og_image` (URL or file upload), `og_type`, `twitter_card`, `twitter_title`, `twitter_description`, `schema_json` (JSON-LD)
- **Sitemap:** `sitemap_include`, `sitemap_changefreq`, `sitemap_priority`

Automatic 301 redirects when a model's `slug` changes:

```php
use LaveroAdmin\Admin\Seo\Traits\TracksSlugRedirects;
use LaveroAdmin\Admin\Seo\Seo;

class Post extends Model
{
    use HasSeo, TracksSlugRedirects;
}

// In AppServiceProvider::boot():
Seo::trackSlugRedirects([
    \App\Models\Post::class => ['pattern' => '/blog/%s', 'label' => 'Post'],
]);
```

3. In your public controller, bind the model, `hreflang` alternates, and Schema.org JSON-LD helpers:

```php
seo()
    ->forModel($post)
    ->setAlternates(['en' => '/en/blog/' . $post->slug, 'ru' => '/ru/blog/' . $post->slug])
    ->addBreadcrumbSchema([
        ['name' => 'Home', 'url' => '/'],
        ['name' => $post->title],
    ])
    ->addArticleSchema([
        'headline'      => $post->title,
        'datePublished' => $post->published_at?->toAtomString(),
    ]);
```

4. Add extra SEO fields at any time from **SEO -> SEO Fields** (or via `Seo::registerMetaField(...)`) without altering any database tables:

```php
Seo::registerMetaField('author', [
    'label'         => 'Meta Author',
    'field_type'    => 'text',
    'meta_tag_type' => 'name',
    'meta_tag_name' => 'author',
    'applies_to'    => 'Post',
]);
```

Register dynamic model entries for `/sitemap.xml` in `AppServiceProvider::boot()` (automatically respects `seo_model_meta` `sitemap_include`, `noindex`, `priority`, and `changefreq`):

```php
use LaveroAdmin\Admin\Seo\Seo;

Seo::registerModelSitemap(
    'posts',
    \App\Models\Post::class,
    fn ($post) => '/blog/' . $post->slug,
    fn ($query) => $query->where('is_published', true)
);
```

## Publishing

Publish extension resources safely for customization:

```bash
php artisan admin:publish seo
php artisan vendor:publish --tag=lavero-admin-seo-views
php artisan vendor:publish --tag=lavero-admin-seo-lang
php artisan vendor:publish --tag=lavero-admin-seo-migrations
```

## License

The MIT License (MIT). See [LICENSE](LICENSE).
