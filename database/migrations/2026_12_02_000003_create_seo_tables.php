<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = config('admin.database.connection') ?: config('database.default');

        $settingsTable = config('admin.extensions.seo.settings_table', 'seo_settings');
        if (!Schema::connection($connection)->hasTable($settingsTable)) {
            Schema::connection($connection)->create($settingsTable, function (Blueprint $table) {
                $table->id();
                $table->string('key', 120)->unique();
                $table->longText('value')->nullable();
                $table->timestamps();
            });
        }

        $metaTable = config('admin.extensions.seo.meta_table', 'seo_meta');
        if (!Schema::connection($connection)->hasTable($metaTable)) {
            Schema::connection($connection)->create($metaTable, function (Blueprint $table) {
                $table->id();
                $table->string('url_pattern', 255)->unique();
                $table->string('match_type', 20)->default('exact')->index();
                $table->string('title', 255)->nullable();
                $table->text('description')->nullable();
                $table->string('keywords', 500)->nullable();
                $table->string('robots', 100)->nullable();
                $table->string('canonical_url', 500)->nullable();
                $table->string('og_title', 255)->nullable();
                $table->text('og_description')->nullable();
                $table->string('og_image', 500)->nullable();
                $table->string('og_type', 60)->nullable();
                $table->longText('schema_json')->nullable();
                $table->integer('priority')->default(0)->index();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        $sitemapTable = config('admin.extensions.seo.sitemap_table', 'seo_sitemap_urls');
        if (!Schema::connection($connection)->hasTable($sitemapTable)) {
            Schema::connection($connection)->create($sitemapTable, function (Blueprint $table) {
                $table->id();
                $table->string('path', 255)->unique();
                $table->string('changefreq', 20)->default('weekly');
                $table->decimal('priority', 2, 1)->default(0.5);
                $table->timestamp('lastmod')->nullable()->index();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        $notFoundTable = config('admin.extensions.seo.not_found_table', 'seo_404_logs');
        if (!Schema::connection($connection)->hasTable($notFoundTable)) {
            Schema::connection($connection)->create($notFoundTable, function (Blueprint $table) {
                $table->id();
                $table->string('path', 500);
                $table->char('path_hash', 40)->unique();
                $table->text('full_url')->nullable();
                $table->text('referer')->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->unsignedBigInteger('hits')->default(1)->index();
                $table->timestamp('last_seen_at')->nullable()->index();
                $table->boolean('is_resolved')->default(false)->index();
                $table->unsignedBigInteger('redirect_id')->nullable()->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        $connection = config('admin.database.connection') ?: config('database.default');

        Schema::connection($connection)->dropIfExists(config('admin.extensions.seo.not_found_table', 'seo_404_logs'));
        Schema::connection($connection)->dropIfExists(config('admin.extensions.seo.sitemap_table', 'seo_sitemap_urls'));
        Schema::connection($connection)->dropIfExists(config('admin.extensions.seo.meta_table', 'seo_meta'));
        Schema::connection($connection)->dropIfExists(config('admin.extensions.seo.settings_table', 'seo_settings'));
    }
};
