<?php

namespace LaveroAdmin\Admin\Seo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SeoField extends Model
{
    public const CACHE_KEY = 'lavero_seo_fields_v1';

    /**
     * Programmatically registered extra SEO fields (code-defined alongside DB-defined fields).
     *
     * @var array<string, array<string, mixed>>
     */
    protected static array $registered = [];

    protected $fillable = [
        'key',
        'label',
        'field_type',
        'options',
        'placeholder',
        'help_text',
        'meta_tag_type',
        'meta_tag_name',
        'applies_to',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active'  => 'boolean',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->setConnection(config('admin.database.connection') ?: config('database.default'));
        $this->setTable(config('admin.extensions.seo.fields_table', 'seo_fields'));
    }

    /**
     * Register a dynamic SEO field programmatically from a service provider or config.
     *
     * @param array<string, mixed> $definition
     */
    public static function registerField(string $key, array $definition): void
    {
        $cleanKey = static::sanitizeKey($key);
        if ($cleanKey === '') {
            return;
        }

        static::$registered[$cleanKey] = array_merge([
            'key'           => $cleanKey,
            'label'         => ucfirst(str_replace('_', ' ', $cleanKey)),
            'field_type'    => 'text',
            'options'       => [],
            'placeholder'   => '',
            'help_text'     => '',
            'meta_tag_type' => 'none',
            'meta_tag_name' => '',
            'applies_to'    => '',
            'sort_order'    => 0,
        ], $definition, ['key' => $cleanKey]);
    }

    public static function sanitizeKey(string $key): string
    {
        $clean = strtolower(trim($key));
        $clean = (string) preg_replace('/[^a-z0-9_]+/', '_', $clean);

        return trim($clean, '_');
    }

    /**
     * Load all active field definitions (DB + programmatic) cached indefinitely.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allActiveCached(): array
    {
        $dbFields = [];

        try {
            $dbFields = Cache::rememberForever(self::CACHE_KEY, function (): array {
                $instance = new static();
                $conn = $instance->getConnectionName();
                if (!Schema::connection($conn)->hasTable($instance->getTable())) {
                    return [];
                }

                return static::where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                    ->map(static function (self $row): array {
                        return [
                            'key'           => static::sanitizeKey((string) $row->key),
                            'label'         => (string) $row->label,
                            'field_type'    => (string) ($row->field_type ?: 'text'),
                            'options'       => static::parseOptions((string) ($row->options ?? '')),
                            'placeholder'   => (string) ($row->placeholder ?? ''),
                            'help_text'     => (string) ($row->help_text ?? ''),
                            'meta_tag_type' => (string) ($row->meta_tag_type ?: 'none'),
                            'meta_tag_name' => trim((string) ($row->meta_tag_name ?? '')),
                            'applies_to'    => trim((string) ($row->applies_to ?? '')),
                            'sort_order'    => (int) $row->sort_order,
                        ];
                    })
                    ->filter(static fn (array $item) => $item['key'] !== '')
                    ->values()
                    ->all();
            });
        } catch (\Throwable) {
            $dbFields = [];
        }

        $merged = [];
        foreach ($dbFields as $field) {
            $merged[$field['key']] = $field;
        }
        foreach (static::$registered as $key => $field) {
            if (!isset($merged[$key])) {
                $field['options'] = is_array($field['options'] ?? null)
                    ? $field['options']
                    : static::parseOptions((string) ($field['options'] ?? ''));
                $merged[$key] = $field;
            }
        }

        $list = array_values($merged);
        usort($list, static fn (array $a, array $b) => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));

        return $list;
    }

    /**
     * Filter active fields applicable to a given Eloquent model class (or all if $modelClass is null).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getForModel(?string $modelClass = null): array
    {
        $fields = static::allActiveCached();
        if ($modelClass === null || $modelClass === '') {
            return $fields;
        }

        $shortName = class_basename($modelClass);

        return array_values(array_filter($fields, static function (array $field) use ($modelClass, $shortName): bool {
            $applies = trim((string) ($field['applies_to'] ?? ''));
            if ($applies === '') {
                return true;
            }

            $targets = array_filter(array_map('trim', explode(',', $applies)));
            foreach ($targets as $target) {
                if (strcasecmp($target, $modelClass) === 0 || strcasecmp($target, $shortName) === 0) {
                    return true;
                }
            }

            return false;
        }));
    }

    /**
     * Parse select options from JSON object or newline-separated "value|Label" / "value" lines.
     *
     * @return array<string, string>
     */
    public static function parseOptions(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return [];
        }

        if (str_starts_with($trimmed, '{') || str_starts_with($trimmed, '[')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                $out = [];
                foreach ($decoded as $k => $v) {
                    $out[(string) $k] = (string) $v;
                }

                return $out;
            }
        }

        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', $trimmed) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (str_contains($line, '|')) {
                [$val, $label] = explode('|', $line, 2);
                $out[trim($val)] = trim($label);
            } else {
                $out[$line] = $line;
            }
        }

        return $out;
    }

    public static function flushCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable) {
        }
    }

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            $model->key = static::sanitizeKey((string) $model->key);
        });

        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }
}
