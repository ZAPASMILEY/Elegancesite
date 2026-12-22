<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HeroSlide extends Model
{
    protected $fillable = [
        'title',
        'subtitle',
        'button_text',
        'button_url',
        'image_path',
         'media_type',
        'sort_order',
        'is_active',
    ];
    
public function isVideo(): bool
{
    return $this->media_type === 'video';
}

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderByDesc('id');
    }

    public function getImageUrlAttribute(): string
    {
        $path = ltrim((string) $this->image_path, '/');

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        $cleanPath = preg_replace('#^(public/|storage/)#', '', $path);

        return Storage::disk('public')->url($cleanPath);
    }
}
