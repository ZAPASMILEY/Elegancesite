<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'color')) {
                $table->string('color', 80)->nullable()->after('sku');
            }
        });

        // Rattrapage des produits existants depuis attributes.couleur si présent
        DB::table('products')->whereNull('color')->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                $attrs = json_decode((string) ($row->attributes ?? '{}'), true);
                $color = is_array($attrs) && ! empty($attrs['couleur'])
                    ? (string) $attrs['couleur']
                    : 'Ivoire';

                DB::table('products')
                    ->where('id', $row->id)
                    ->update(['color' => $color]);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'color')) {
                $table->dropColumn('color');
            }
        });
    }
};
