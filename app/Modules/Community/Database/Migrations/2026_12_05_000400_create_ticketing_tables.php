<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Event ticketing with QR check-in (earning strategy, step 4). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('listing_id')->index(); // an event ad (Listings module)
            $table->foreignId('organiser_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 60);                       // "General", "Family (4)", "VIP"
            $table->unsignedInteger('price_cents');            // 0 = free
            $table->string('currency', 3);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('sold')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ticket_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('subtotal_cents');
            $table->unsignedInteger('fee_cents');
            $table->string('currency', 3);
            $table->string('status', 10)->default('pending')->index(); // pending | paid
            $table->unsignedBigInteger('purchase_id')->nullable();      // Billing purchase
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_order_id')->constrained()->cascadeOnDelete();
            $table->string('code', 16)->unique();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('ticket_orders');
        Schema::dropIfExists('ticket_types');
    }
};
