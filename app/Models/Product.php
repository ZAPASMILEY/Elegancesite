<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'sku',
        'short_description',
        'description',
        'price_sale',
        'price_rent',
        'deposit_amount',
        'stock',
        'is_available_sale',
        'is_available_rent',
        'is_featured',
        'is_active',
        'attributes',
    ];

    protected $casts = [
        'price_sale' => 'decimal:2',
        'price_rent' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'stock' => 'integer',
        'is_available_sale' => 'boolean',
        'is_available_rent' => 'boolean',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'attributes' => 'array',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function currentPromotion(): ?Promotion
    {
        return $this->category?->activePromotions->first();
    }

    public function basePriceFor(string $transactionType): ?float
    {
        $basePrice = $transactionType === 'rent' ? $this->price_rent : $this->price_sale;

        return $basePrice === null ? null : (float) $basePrice;
    }

    public function priceFor(string $transactionType): ?float
    {
        $basePrice = $this->basePriceFor($transactionType);

        if ($basePrice === null) {
            return null;
        }

        $promotion = $this->currentPromotion();

        if ($promotion === null) {
            return $basePrice;
        }

        return round(
            $basePrice * (100 - (float) $promotion->discount_percentage) / 100,
            2
        );
    }

    public function media(): HasMany
    {
        return $this->hasMany(ProductMedia::class)->orderBy('sort_order');
    }

    public function primaryMedia(): HasOne
    {
        return $this->hasOne(ProductMedia::class)->where('is_primary', true);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->where('is_approved', true)->latest();
    }

    // Filtre dynamique sur les attributs JSON : ['silhouette' => 'Sirène', 'couleur' => 'Ivoire']
    public function scopeFilterByAttributes(Builder $query, array $filters): Builder
    {
        foreach ($filters as $key => $value) {
            if (blank($value)) {
                continue;
            }

            if (is_array($value)) {
                $query->where(function (Builder $sub) use ($key, $value) {
                    foreach ($value as $item) {
                        $sub->orWhereJsonContains("attributes->{$key}", $item);
                    }
                });
            } else {
                $query->where("attributes->{$key}", $value);
            }
        }

        return $query;
    }
}
