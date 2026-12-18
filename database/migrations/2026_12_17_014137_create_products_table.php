<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku')->nullable()->unique();
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();

            // Double tarification (Vente & Location)
            $table->decimal('price_sale', 12, 2)->nullable();
            $table->decimal('price_rent', 12, 2)->nullable();
            $table->decimal('deposit_amount', 12, 2)->nullable(); // Caution pour location

            $table->integer('stock')->default(1);
            $table->boolean('is_available_sale')->default(true);
            $table->boolean('is_available_rent')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);

            // Attributs flexibles pour le filtrage multicritère façon Missacc
            // Ex: {"silhouette": "Sirène", "couleur": "Ivoire", "tissu": "Dentelle", "tailles": ["S","M","L","Sur-mesure"]}
            $table->json('attributes')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
