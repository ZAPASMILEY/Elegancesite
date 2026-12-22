<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Promotion extends Model
{
    public const CHANNEL_WHATSAPP = 'whatsapp';

    public const CHANNEL_SITE = 'site';

    public const CHANNEL_BOTH = 'both';

    protected $fillable = [
        'title',
        'discount_percentage',
        'poster_path',
        'starts_at',
        'ends_at',
        'is_active',
        'distribution_channel',
    ];

    protected $casts = [
        'discount_percentage' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_promotion');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now());
    }

    public function isPublishedOnSite(): bool
    {
        return in_array($this->distribution_channel, [self::CHANNEL_SITE, self::CHANNEL_BOTH], true);
    }

    public function canShareOnWhatsApp(): bool
    {
        return in_array($this->distribution_channel, [self::CHANNEL_WHATSAPP, self::CHANNEL_BOTH], true);
    }
}
