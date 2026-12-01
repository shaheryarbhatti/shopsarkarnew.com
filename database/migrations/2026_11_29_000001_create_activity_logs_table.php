<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event', 40)->index();          // add_to_cart | checkout_view | place_order
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('session_id', 64)->nullable();
            $table->string('ip', 45)->nullable()->index();  // IPv4 or IPv6
            $table->string('user_agent', 512)->nullable();
            $table->string('url', 512)->nullable();

            // Location — filled in LATER (never during the shopper's request).
            $table->string('country', 80)->nullable();
            $table->string('region', 80)->nullable();
            $table->string('city', 120)->nullable();
            $table->boolean('geo_resolved')->default(false)->index();

            $table->json('meta')->nullable();               // product_id, order_number, total, etc.
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
