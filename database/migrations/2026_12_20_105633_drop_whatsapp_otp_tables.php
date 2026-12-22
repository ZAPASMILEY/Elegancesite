<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('whatsapp_otps');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'whatsapp_identity_hash')) {
                $table->dropColumn('whatsapp_identity_hash');
            }
            if (Schema::hasColumn('users', 'whatsapp_verified_at')) {
                $table->dropColumn('whatsapp_verified_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('whatsapp_verified_at')->nullable();
            $table->string('whatsapp_identity_hash', 64)->nullable();
        });
    }
};
