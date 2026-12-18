<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class EleganceNoceSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = env('ADMIN_SEED_PASSWORD');
        if (! is_string($adminPassword) || $adminPassword === '') {
            throw new RuntimeException('Define ADMIN_SEED_PASSWORD before running the database seeder.');
        }

        User::updateOrCreate(
            ['email' => 'admin@elegancenoce.local'],
            [
                'name' => 'Admin Élégance Noce',
                'password' => Hash::make($adminPassword),
                'is_admin' => true,
            ]
        );

        $defaults = [
            'site_name' => 'Élégance Noce',
            'site_tagline' => 'Robes de Mariée, Cérémonie & Soirée',
            'primary_color' => '#C5A059',
            'secondary_color' => '#1A1A1A',
            'background_color' => '#FAF8F5',
            'currency' => 'FCFA',
            'whatsapp_number' => '+22670000000',
            'showroom_address' => 'Ouagadougou, Burkina Faso',
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        Cache::forget('app_settings_map');
    }
}
