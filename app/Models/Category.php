<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'description',
        'image',
        'filter_schema',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'filter_schema' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function availableFilterSchema(): array
    {
        $schema = config('catalog_filters.categories.'.$this->slug, []);
        $schema = is_array($schema) ? $schema : [];
        $storedSchema = is_array($this->filter_schema) ? $this->filter_schema : [];

        foreach ($storedSchema as $key => $options) {
            if (! is_string($key) || ! preg_match('/^[a-z][a-z0-9_]*$/', $key) || ! is_array($options)) {
                continue;
            }

            $storedOptions = array_filter(
                $options,
                static fn (mixed $option): bool => is_string($option) && trim($option) !== ''
            );
            $defaultOptions = is_array($schema[$key] ?? null) ? $schema[$key] : [];
            $schema[$key] = array_values(array_unique([...$defaultOptions, ...$storedOptions]));
        }

        return $schema;
    }

    public static function filterLabel(string $key): string
    {
        return config('catalog_filters.labels.'.$key, Str::headline($key));
    }
}
