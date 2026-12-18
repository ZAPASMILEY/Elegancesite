<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_reviews')) {
            return;
        }

        Schema::table('store_reviews', function (Blueprint $table) {
            if (! Schema::hasColumn('store_reviews', 'is_featured')) {
                $table->boolean('is_featured')->default(false)->after('is_approved');
            }
            if (! Schema::hasColumn('store_reviews', 'admin_note')) {
                $table->string('admin_note')->nullable()->after('is_featured');
            }
        });

        Schema::table('store_reviews', function (Blueprint $table) {
            $table->boolean('is_approved')->default(false)->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('store_reviews')) {
            return;
        }

        Schema::table('store_reviews', function (Blueprint $table) {
            if (Schema::hasColumn('store_reviews', 'admin_note')) {
                $table->dropColumn('admin_note');
            }
            if (Schema::hasColumn('store_reviews', 'is_featured')) {
                $table->dropColumn('is_featured');
            }
        });
    }
};
