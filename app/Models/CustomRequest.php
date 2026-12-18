<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomRequest extends Model
{
    protected $fillable = [
        'customer_name',
        'customer_phone',
        'customer_email',
        'event_date',
        'description',
        'measurements',
        'reference_image',
        'status',
        'quoted_price',
    ];

    protected $casts = [
        'event_date' => 'date',
        'measurements' => 'array',
        'quoted_price' => 'decimal:2',
    ];
}
