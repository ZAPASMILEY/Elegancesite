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
        Schema::table('users', function (Blueprint $table) {
            $columns = array_filter(
                ['whatsapp_code_hash', 'whatsapp_code_expires_at', 'whatsapp_attempts'],
                fn (string $column): bool => Schema::hasColumn('users', $column)
            );

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'whatsapp_code_hash')) {
                $table->string('whatsapp_code_hash')->nullable();
            }

            if (! Schema::hasColumn('users', 'whatsapp_code_expires_at')) {
                $table->timestamp('whatsapp_code_expires_at')->nullable();
            }

            if (! Schema::hasColumn('users', 'whatsapp_attempts')) {
                $table->unsignedTinyInteger('whatsapp_attempts')->default(0);
            }
        });
    }
};
