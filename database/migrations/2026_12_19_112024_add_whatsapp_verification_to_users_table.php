<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'whatsapp_code_hash')) {
                $table->string('whatsapp_code_hash')->nullable();
            }
            if (! Schema::hasColumn('users', 'whatsapp_code_expires_at')) {
                $table->timestamp('whatsapp_code_expires_at')->nullable();
            }
            if (! Schema::hasColumn('users', 'whatsapp_verified_at')) {
                $table->timestamp('whatsapp_verified_at')->nullable();
            }
            if (! Schema::hasColumn('users', 'whatsapp_attempts')) {
                $table->unsignedTinyInteger('whatsapp_attempts')->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = [
                'whatsapp_code_hash',
                'whatsapp_code_expires_at',
                'whatsapp_verified_at',
                'whatsapp_attempts',
            ];

            $existing = array_filter($columns, fn ($col) => Schema::hasColumn('users', $col));
            if (! empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
