<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = config('admin.database.connection') ?: config('database.default');
        $tableName = config('admin.extensions.seo.redirects_table', 'seo_redirects');

        if (!Schema::connection($connection)->hasTable($tableName)) {
            return;
        }

        Schema::connection($connection)->table($tableName, function (Blueprint $table) use ($connection, $tableName) {
            if (!Schema::connection($connection)->hasColumn($tableName, 'match_type')) {
                $table->string('match_type', 20)->default('exact')->after('target_url')->index();
            }

            if (!Schema::connection($connection)->hasColumn($tableName, 'preserve_query')) {
                $table->boolean('preserve_query')->default(true)->after('status_code');
            }
        });
    }

    public function down(): void
    {
        $connection = config('admin.database.connection') ?: config('database.default');
        $tableName = config('admin.extensions.seo.redirects_table', 'seo_redirects');

        if (!Schema::connection($connection)->hasTable($tableName)) {
            return;
        }

        Schema::connection($connection)->table($tableName, function (Blueprint $table) use ($connection, $tableName) {
            if (Schema::connection($connection)->hasColumn($tableName, 'match_type')) {
                $table->dropColumn('match_type');
            }

            if (Schema::connection($connection)->hasColumn($tableName, 'preserve_query')) {
                $table->dropColumn('preserve_query');
            }
        });
    }
};
