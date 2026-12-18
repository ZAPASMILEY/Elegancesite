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
        Schema::create('custom_requests', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('customer_email')->nullable();
            $table->date('event_date')->nullable();
            $table->text('description');
            $table->json('measurements')->nullable(); // ex: {"tour_poitrine": 90, "taille": 70, "hanches": 96}
            $table->string('reference_image')->nullable();
            $table->string('status')->default('new'); // new, quoted, accepted, in_progress, completed, cancelled
            $table->decimal('quoted_price', 12, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_requests');
    }
};
