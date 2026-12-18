<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductMedia;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DemoDressesSeeder extends Seeder
{
    public function run(): void
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory('products');

        $mediaColumn = $this->resolveMediaPathColumn();

        $category = Category::firstOrCreate(
            ['slug' => 'robes-de-mariee'],
            [
                'name' => 'Robes de mariée',
                'description' => 'Collections nuptiales, coupes princesses, sirènes et dentelles.',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        // Mets DEMO_DOWNLOAD_PHOTOS=true dans .env pour tenter le téléchargement de photos réelles
        $downloadRealPhotos = filter_var(env('DEMO_DOWNLOAD_PHOTOS', false), FILTER_VALIDATE_BOOLEAN);

        $dresses = [
            [
                'name' => 'Robe Princesse Céleste',
                'sku' => 'EN-MAR-01',
                'sale' => 350000,
                'rent' => 140000,
                'size' => ['36', '38', '40'],
                'color' => 'Ivoire',
                'bg_top' => '#EFE7DA',
                'bg_bottom' => '#D8C7AE',
                'accent' => '#C5A059',
                'cut' => 'princess',
                'photo_url' => 'https://images.unsplash.com/photo-1594552072238-b8a33785b261?auto=format&fit=crop&w=900&h=1200&q=80',
            ],
            [
                'name' => 'Robe Sirène Dentelle',
                'sku' => 'EN-MAR-02',
                'sale' => 420000,
                'rent' => 165000,
                'size' => ['36', '38'],
                'color' => 'Blanc cassé',
                'bg_top' => '#EAE4DC',
                'bg_bottom' => '#CBBFA9',
                'accent' => '#9E7B47',
                'cut' => 'mermaid',
                'photo_url' => 'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=900&h=1200&q=80',
            ],
            [
                'name' => 'Robe Empire Étoile',
                'sku' => 'EN-MAR-03',
                'sale' => 295000,
                'rent' => 115000,
                'size' => ['38', '40', '42'],
                'color' => 'Champagne',
                'bg_top' => '#F4E8D8',
                'bg_bottom' => '#D7BC95',
                'accent' => '#B88D4A',
                'cut' => 'empire',
                'photo_url' => 'https://images.unsplash.com/photo-1546193430-c2d207739ed7?auto=format&fit=crop&w=900&h=1200&q=80',
            ],
            [
                'name' => 'Robe Manches Longues Aura',
                'sku' => 'EN-MAR-04',
                'sale' => 380000,
                'rent' => 150000,
                'size' => ['36', '40'],
                'color' => 'Ivoire',
                'bg_top' => '#ECE6DD',
                'bg_bottom' => '#C6B9A5',
                'accent' => '#8A6D3B',
                'cut' => 'sleeves',
                'photo_url' => 'https://images.unsplash.com/photo-1522653216850-4f1415a174fb?auto=format&fit=crop&w=900&h=1200&q=80',
            ],
            [
                'name' => 'Robe Satin Royale',
                'sku' => 'EN-MAR-05',
                'sale' => 460000,
                'rent' => 180000,
                'size' => ['38', '42'],
                'color' => 'Blanc pur',
                'bg_top' => '#E8E4DE',
                'bg_bottom' => '#C2BCB3',
                'accent' => '#C5A059',
                'cut' => 'column',
                'photo_url' => 'https://images.unsplash.com/photo-1509941988551-3e2b78ee9930?auto=format&fit=crop&w=900&h=1200&q=80',
            ],
            [
                'name' => 'Robe Tulle Douceur',
                'sku' => 'EN-MAR-06',
                'sale' => 310000,
                'rent' => 120000,
                'size' => ['36', '38', '40', '42'],
                'color' => 'Poudre',
                'bg_top' => '#F5E7E2',
                'bg_bottom' => '#D8BBAE',
                'accent' => '#B5896B',
                'cut' => 'princess',
                'photo_url' => 'https://images.unsplash.com/photo-1511285560929-80b456fea0bc?auto=format&fit=crop&w=900&h=1200&q=80',
            ],
        ];

        foreach ($dresses as $index => $item) {
            $slug = Str::slug($item['name']);
            $filename = $this->storeDressMedia($disk, $slug, $item, $downloadRealPhotos);

            $product = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $category->id,
                    'name' => $item['name'],
                    'sku' => $item['sku'],
                    'description' => 'Modèle de démonstration pour valider la grille catégorie, les filtres et la fiche produit.',
                    'price_sale' => $item['sale'],
                    'price_rent' => $item['rent'],
                    'deposit_amount' => 100000,
                    'is_available_sale' => true,
                    'is_available_rent' => true,
                    'is_featured' => $index < 2,
                    'is_active' => true,
                    'attributes' => [
                        'tailles' => $item['size'],
                        'couleur' => $item['color'],
                    ],
                ]
            );

            // Nettoie d'anciens SVG si on bascule vers un JPG
            ProductMedia::where('product_id', $product->id)
                ->where($mediaColumn, '!=', $filename)
                ->where($mediaColumn, 'like', 'products/'.$slug.'.%')
                ->delete();

            $mediaValues = [
                'is_primary' => true,
                'sort_order' => 1,
            ];

            if (Schema::hasColumn('product_media', 'type')) {
                $mediaValues['type'] = 'image';
            }

            ProductMedia::updateOrCreate(
                [
                    'product_id' => $product->id,
                    $mediaColumn => $filename,
                ],
                $mediaValues
            );
        }
    }

    private function storeDressMedia($disk, string $slug, array $item, bool $downloadRealPhotos): string
    {
        if ($downloadRealPhotos && ! empty($item['photo_url'])) {
            try {
                $response = Http::timeout(12)->get($item['photo_url']);
                if ($response->successful() && strlen($response->body()) > 5000) {
                    $jpgPath = "products/{$slug}.jpg";
                    $disk->put($jpgPath, $response->body());

                    return $jpgPath;
                }
            } catch (\Throwable) {
                // Fallback silencieux vers le visuel éditorial local
            }
        }

        $svgPath = "products/{$slug}.svg";
        $disk->put($svgPath, $this->buildEditorialSvg($item));

        return $svgPath;
    }

    private function buildEditorialSvg(array $item): string
    {
        $name = htmlspecialchars($item['name'], ENT_XML1);
        $sku = htmlspecialchars($item['sku'], ENT_XML1);
        $color = htmlspecialchars($item['color'], ENT_XML1);
        $bgTop = $item['bg_top'];
        $bgBottom = $item['bg_bottom'];
        $accent = $item['accent'];

        $skirtPath = match ($item['cut']) {
            'mermaid' => 'M405 450 C395 560, 355 640, 375 740 C340 850, 250 960, 210 1030 L690 1030 C650 960, 560 850, 525 740 C545 640, 505 560, 495 450 Z',
            'column' => 'M400 450 L360 1030 L540 1030 L500 450 Z',
            'empire' => 'M405 430 C340 520, 240 800, 195 1030 L705 1030 C660 800, 560 520, 495 430 Z',
            default => 'M405 450 C310 620, 185 850, 130 1030 L770 1030 C715 850, 590 620, 495 450 Z',
        };

        $sleevesSvg = $item['cut'] === 'sleeves'
            ? '<path d="M405 315 C345 360, 315 470, 305 600" fill="none" stroke="#FFFFFF" stroke-width="26" stroke-linecap="round"/><path d="M495 315 C555 360, 585 470, 595 600" fill="none" stroke="#FFFFFF" stroke-width="26" stroke-linecap="round"/>'
            : '<path d="M405 315 C365 340, 355 380, 375 400" fill="none" stroke="#FFFFFF" stroke-width="14" stroke-linecap="round"/><path d="M495 315 C535 340, 545 380, 525 400" fill="none" stroke="#FFFFFF" stroke-width="14" stroke-linecap="round"/>';

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="900" height="1200" viewBox="0 0 900 1200">
  <defs>
    <linearGradient id="studioBg" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0%" stop-color="{$bgTop}"/>
      <stop offset="100%" stop-color="{$bgBottom}"/>
    </linearGradient>
    <linearGradient id="silkGrad" x1="0" y1="0" x2="1" y2="0">
      <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.72"/>
      <stop offset="50%" stop-color="#FFFFFF" stop-opacity="0.96"/>
      <stop offset="100%" stop-color="#F6F1EA" stop-opacity="0.78"/>
    </linearGradient>
  </defs>

  <rect width="900" height="1200" fill="url(#studioBg)"/>
  <rect x="38" y="38" width="824" height="1124" fill="none" stroke="{$accent}" stroke-opacity="0.45" stroke-width="1.5"/>

  <!-- Voile d'arrière-plan -->
  <path d="M450 185 C340 360, 250 690, 190 1035 L710 1035 C650 690, 560 360, 450 185 Z" fill="#FFFFFF" fill-opacity="0.28"/>

  <!-- Silhouette éditoriale -->
  <circle cx="450" cy="235" r="46" fill="#E8D5C4"/>
  <path d="M432 276 L432 318 L468 318 L468 276 Z" fill="#E8D5C4"/>
  {$sleevesSvg}

  <!-- Corsage -->
  <path d="M402 315 Q450 350 498 315 L502 452 L398 452 Z" fill="url(#silkGrad)" stroke="{$accent}" stroke-width="1.5"/>

  <!-- Jupe -->
  <path d="{$skirtPath}" fill="url(#silkGrad)" stroke="{$accent}" stroke-width="1.5"/>

  <!-- Plis subtils -->
  <line x1="450" y1="452" x2="450" y2="1030" stroke="{$accent}" stroke-opacity="0.25" stroke-width="1.5"/>
  <line x1="422" y1="452" x2="365" y2="1030" stroke="{$accent}" stroke-opacity="0.18" stroke-width="1.2"/>
  <line x1="478" y1="452" x2="535" y2="1030" stroke="{$accent}" stroke-opacity="0.18" stroke-width="1.2"/>

  <!-- Cartouche bas -->
  <rect x="70" y="1055" width="760" height="84" fill="#1A1A1A" fill-opacity="0.86"/>
  <text x="450" y="1093" text-anchor="middle" font-family="Georgia, serif" font-size="26" fill="#FFFFFF">{$name}</text>
  <text x="450" y="1123" text-anchor="middle" font-family="Arial, sans-serif" font-size="14" letter-spacing="4" fill="#C5A059">{$sku} • {$color}</text>
</svg>
SVG;
    }

    private function resolveMediaPathColumn(): string
    {
        $candidates = ['path', 'file_path', 'image_path', 'url', 'filename', 'src'];

        foreach ($candidates as $column) {
            if (Schema::hasColumn('product_media', $column)) {
                return $column;
            }
        }

        $columns = implode(', ', Schema::getColumnListing('product_media'));
        throw new RuntimeException("Aucune colonne média reconnue dans product_media. Colonnes trouvées : {$columns}");
    }
}
