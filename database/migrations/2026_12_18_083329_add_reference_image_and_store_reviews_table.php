<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('custom_requests')) {
            Schema::table('custom_requests', function (Blueprint $table) {
                if (! Schema::hasColumn('custom_requests', 'reference_image')) {
                    $table->string('reference_image')->nullable()->after('description');
                }
            });
        }

        if (! Schema::hasTable('store_reviews')) {
            Schema::create('store_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('author_name');
                $table->unsignedTinyInteger('rating'); // 1 à 5
                $table->text('comment');
                $table->boolean('is_approved')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('store_reviews');

        if (Schema::hasTable('custom_requests')) {
            Schema::table('custom_requests', function (Blueprint $table) {
                if (Schema::hasColumn('custom_requests', 'reference_image')) {
                    $table->dropColumn('reference_image');
                }
            });
        }
    }
};
