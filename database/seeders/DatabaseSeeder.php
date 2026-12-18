<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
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

        // 1. Paramètres globaux, thème dynamique & feature flags (Marque blanche)
        $settings = [
            // Identité
            ['key' => 'site_name', 'value' => 'Élégance Noce', 'group' => 'general', 'type' => 'text'],
            ['key' => 'site_tagline', 'value' => 'Maison de Couture — Robes de Mariée & Cérémonie', 'group' => 'general', 'type' => 'text'],
            ['key' => 'currency', 'value' => 'FCFA', 'group' => 'general', 'type' => 'text'],

            // Thème (couleurs injectées en variables CSS)
            ['key' => 'primary_color', 'value' => '#C5A059', 'group' => 'theme', 'type' => 'color'],
            ['key' => 'secondary_color', 'value' => '#1A1A1A', 'group' => 'theme', 'type' => 'color'],
            ['key' => 'background_color', 'value' => '#FAF8F5', 'group' => 'theme', 'type' => 'color'],

            // Contact
            ['key' => 'whatsapp_number', 'value' => '+22670000000', 'group' => 'contact', 'type' => 'text'],
            ['key' => 'contact_email', 'value' => 'contact@elegancenoce.bf', 'group' => 'contact', 'type' => 'text'],
            ['key' => 'showroom_address', 'value' => 'Ouagadougou, Burkina Faso', 'group' => 'contact', 'type' => 'text'],

            // Feature Flags (modules activables sans recoder)
            ['key' => 'enable_sale', 'value' => '1', 'group' => 'features', 'type' => 'boolean'],
            ['key' => 'enable_rental', 'value' => '1', 'group' => 'features', 'type' => 'boolean'],
            ['key' => 'enable_appointments', 'value' => '1', 'group' => 'features', 'type' => 'boolean'],
            ['key' => 'enable_custom_requests', 'value' => '1', 'group' => 'features', 'type' => 'boolean'],
            ['key' => 'enable_whatsapp_checkout', 'value' => '1', 'group' => 'features', 'type' => 'boolean'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        // 2. Catégories avec leurs schémas de filtres dynamiques (JSON)
        $weddingSchema = [
            'silhouette' => ['Princesse', 'Sirène', 'Trapèze / A-Line', 'Empire'],
            'couleur' => ['Ivoire', 'Blanc pur', 'Champagne', 'Poudre'],
            'tissu' => ['Dentelle', 'Satin', 'Tulle', 'Soie'],
            'tailles' => ['XS', 'S', 'M', 'L', 'XL', 'Sur-mesure'],
        ];

        $eveningSchema = [
            'silhouette' => ['Sirène', 'Fendue', 'Moulante', 'Trapèze'],
            'couleur' => ['Bordeaux', 'Noir', 'Émeraude', 'Or', 'Bleu Nuit'],
            'tissu' => ['Satin', 'Velours', 'Paillettes', 'Mousseline'],
            'tailles' => ['XS', 'S', 'M', 'L', 'XL', 'Sur-mesure'],
        ];

        $catWedding = Category::updateOrCreate(
            ['slug' => 'robes-de-mariee'],
            [
                'name' => 'Robes de Mariée',
                'description' => 'Collection exclusive de robes de mariée disponibles à la vente, en location ou sur-mesure.',
                'filter_schema' => $weddingSchema,
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $catEvening = Category::updateOrCreate(
            ['slug' => 'robes-de-soiree'],
            [
                'name' => 'Robes de Soirée',
                'description' => 'Tenues d’exception pour galas, réceptions et grands événements.',
                'filter_schema' => $eveningSchema,
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        // 3. Produits de démonstration (Vente & Location + Attributs JSON)
        $products = [
            [
                'category_id' => $catWedding->id,
                'name' => 'Robe Princesse Céleste',
                'sku' => 'EN-MAR-001',
                'short_description' => 'Robe de mariée princesse en tulle brodé et dentelle fine.',
                'description' => 'Un bustier délicatement perlé associé à une jupe volumineuse en tulle de soie avec traîne cathédrale.',
                'price_sale' => 350000,
                'price_rent' => 120000,
                'deposit_amount' => 75000,
                'stock' => 2,
                'is_available_sale' => true,
                'is_available_rent' => true,
                'is_featured' => true,
                'attributes' => [
                    'silhouette' => 'Princesse',
                    'couleur' => 'Ivoire',
                    'tissu' => 'Tulle',
                    'tailles' => ['S', 'M', 'L', 'Sur-mesure'],
                ],
            ],
            [
                'category_id' => $catWedding->id,
                'name' => 'Robe Sirène Lumière',
                'sku' => 'EN-MAR-002',
                'short_description' => 'Coupe sirène ajustée en dentelle de Calais.',
                'description' => 'Une silhouette élancée mettant en valeur les courbes avec un dos nu raffiné et des finitions main.',
                'price_sale' => 420000,
                'price_rent' => 150000,
                'deposit_amount' => 100000,
                'stock' => 1,
                'is_available_sale' => true,
                'is_available_rent' => true,
                'is_featured' => true,
                'attributes' => [
                    'silhouette' => 'Sirène',
                    'couleur' => 'Blanc pur',
                    'tissu' => 'Dentelle',
                    'tailles' => ['XS', 'S', 'M', 'Sur-mesure'],
                ],
            ],
            [
                'category_id' => $catEvening->id,
                'name' => 'Robe Gala Émeraude',
                'sku' => 'EN-SOI-001',
                'short_description' => 'Robe longue fendue en satin soyeux vert émeraude.',
                'description' => 'Idéale pour les mariages et réceptions de prestige, drapée à la taille pour un tombé impeccable.',
                'price_sale' => 95000,
                'price_rent' => 35000,
                'deposit_amount' => 25000,
                'stock' => 4,
                'is_available_sale' => true,
                'is_available_rent' => true,
                'is_featured' => true,
                'attributes' => [
                    'silhouette' => 'Fendue',
                    'couleur' => 'Émeraude',
                    'tissu' => 'Satin',
                    'tailles' => ['S', 'M', 'L', 'XL'],
                ],
            ],
        ];

        foreach ($products as $data) {
            Product::updateOrCreate(
                ['slug' => Str::slug($data['name'])],
                $data
            );
        }

        Cache::forget('app_settings_map');
    }
}
