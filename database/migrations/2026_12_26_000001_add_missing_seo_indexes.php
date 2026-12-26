<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = config('admin.database.connection') ?: config('database.default');
        $schema = Schema::connection($connection);

        if ($schema->hasTable('seo_redirects')) {
            $schema->table('seo_redirects', function (Blueprint $table) {
                try {
                    $table->index('hits', 'seo_redirects_hits_index');
                } catch (\Throwable) {
                }
                try {
                    $table->index('status_code', 'seo_redirects_status_code_index');
                } catch (\Throwable) {
                }
            });
        }

        if ($schema->hasTable('seo_meta')) {
            $schema->table('seo_meta', function (Blueprint $table) {
                try {
                    $table->index(['is_active', 'match_type', 'priority'], 'seo_meta_active_type_priority_index');
                } catch (\Throwable) {
                }
            });
        }

        if ($schema->hasTable('seo_404_logs')) {
            $schema->table('seo_404_logs', function (Blueprint $table) {
                try {
                    $table->index(['is_resolved', 'hits'], 'seo_404_logs_resolved_hits_index');
                } catch (\Throwable) {
                }
            });
        }
    }

    public function down(): void
    {
        $connection = config('admin.database.connection') ?: config('database.default');
        $schema = Schema::connection($connection);

        if ($schema->hasTable('seo_redirects')) {
            $schema->table('seo_redirects', function (Blueprint $table) {
                try {
                    $table->dropIndex('seo_redirects_hits_index');
                } catch (\Throwable) {
                }
                try {
                    $table->dropIndex('seo_redirects_status_code_index');
                } catch (\Throwable) {
                }
            });
        }

        if ($schema->hasTable('seo_meta')) {
            $schema->table('seo_meta', function (Blueprint $table) {
                try {
                    $table->dropIndex('seo_meta_active_type_priority_index');
                } catch (\Throwable) {
                }
            });
        }

        if ($schema->hasTable('seo_404_logs')) {
            $schema->table('seo_404_logs', function (Blueprint $table) {
                try {
                    $table->dropIndex('seo_404_logs_resolved_hits_index');
                } catch (\Throwable) {
                }
            });
        }
    }
};
