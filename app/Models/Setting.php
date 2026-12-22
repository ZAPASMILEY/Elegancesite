<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
        'type',
    ];

    // Récupère une valeur de configuration avec mise en cache légère
    public static function get(string $key, mixed $default = null): mixed
    {
        $settings = Cache::rememberForever('app_settings_map', function () {
            return static::query()->pluck('value', 'key')->toArray();
        });

        if (! array_key_exists($key, $settings) || $settings[$key] === null) {
            return $default;
        }

        return $settings[$key];
    }
    public static function set(string $key, mixed $value, string $group = 'general', string $type = 'text'): void
{
    static::updateOrCreate(
        ['key' => $key],
        ['value' => $value, 'group' => $group, 'type' => $type]
    );
}

    // Vide le cache automatiquement dès qu'un paramètre est créé ou modifié
    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('app_settings_map'));
        static::deleted(fn () => Cache::forget('app_settings_map'));
    }
}
