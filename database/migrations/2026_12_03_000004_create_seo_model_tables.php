<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = config('admin.database.connection') ?: config('database.default');

        $fieldsTable = config('admin.extensions.seo.fields_table', 'seo_fields');
        if (!Schema::connection($connection)->hasTable($fieldsTable)) {
            Schema::connection($connection)->create($fieldsTable, function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->string('label', 255);
                $table->string('field_type', 30)->default('text');
                $table->text('options')->nullable();
                $table->string('placeholder', 255)->nullable();
                $table->string('help_text', 500)->nullable();
                $table->string('meta_tag_type', 20)->default('none');
                $table->string('meta_tag_name', 120)->nullable();
                $table->string('applies_to', 500)->nullable();
                $table->integer('sort_order')->default(0)->index();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        $modelMetaTable = config('admin.extensions.seo.model_meta_table', 'seo_model_meta');
        if (!Schema::connection($connection)->hasTable($modelMetaTable)) {
            Schema::connection($connection)->create($modelMetaTable, function (Blueprint $table) {
                $table->id();
                $table->string('seoable_type', 191);
                $table->string('seoable_id', 64);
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
                $table->boolean('sitemap_include')->default(true)->index();
                $table->decimal('sitemap_priority', 2, 1)->default(0.7);
                $table->string('sitemap_changefreq', 20)->default('weekly');
                $table->longText('extra')->nullable();
                $table->timestamps();

                $table->unique(['seoable_type', 'seoable_id'], 'seo_model_meta_seoable_unique');
            });
        }
    }

    public function down(): void
    {
        $connection = config('admin.database.connection') ?: config('database.default');

        Schema::connection($connection)->dropIfExists(config('admin.extensions.seo.model_meta_table', 'seo_model_meta'));
        Schema::connection($connection)->dropIfExists(config('admin.extensions.seo.fields_table', 'seo_fields'));
    }
};
