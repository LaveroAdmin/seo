<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = config('admin.database.connection') ?: config('database.default');

        $tables = [
            config('admin.extensions.seo.meta_table', 'seo_meta'),
            config('admin.extensions.seo.model_meta_table', 'seo_model_meta'),
        ];

        foreach ($tables as $tableName) {
            if (!Schema::connection($connection)->hasTable($tableName)) {
                continue;
            }

            Schema::connection($connection)->table($tableName, function (Blueprint $table) use ($connection, $tableName) {
                if (!Schema::connection($connection)->hasColumn($tableName, 'raw_title')) {
                    $table->boolean('raw_title')->default(false)->after('title');
                }
                if (!Schema::connection($connection)->hasColumn($tableName, 'twitter_card')) {
                    $table->string('twitter_card', 40)->nullable()->after('og_type');
                }
                if (!Schema::connection($connection)->hasColumn($tableName, 'twitter_title')) {
                    $table->string('twitter_title', 255)->nullable()->after('twitter_card');
                }
                if (!Schema::connection($connection)->hasColumn($tableName, 'twitter_description')) {
                    $table->text('twitter_description')->nullable()->after('twitter_title');
                }
            });
        }
    }

    public function down(): void
    {
        $connection = config('admin.database.connection') ?: config('database.default');

        $tables = [
            config('admin.extensions.seo.meta_table', 'seo_meta'),
            config('admin.extensions.seo.model_meta_table', 'seo_model_meta'),
        ];

        foreach ($tables as $tableName) {
            if (!Schema::connection($connection)->hasTable($tableName)) {
                continue;
            }

            Schema::connection($connection)->table($tableName, function (Blueprint $table) use ($connection, $tableName) {
                $cols = array_filter(
                    ['raw_title', 'twitter_card', 'twitter_title', 'twitter_description'],
                    static fn (string $col) => Schema::connection($connection)->hasColumn($tableName, $col)
                );
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
