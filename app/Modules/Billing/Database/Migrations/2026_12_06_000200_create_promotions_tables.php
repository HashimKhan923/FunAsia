<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Earning strategy, step 5: radio promo codes ("Listen and earn"), seasonal pack offers
 * (double bumps before Eid) and the launch offer for the first posters in each city.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();          // stored upper case: "EIDRADIO"
            $table->string('product', 20);                 // bump | highlight | feature
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedSmallInteger('credit_days')->default(90);
            $table->unsignedInteger('max_uses')->nullable(); // null = unlimited
            $table->unsignedInteger('uses')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('note', 200)->nullable();         // "Read on the breakfast show, 12 Feb"
            $table->timestamps();
        });

        Schema::create('promo_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promo_code_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['promo_code_id', 'user_id']);
        });

        Schema::create('seasonal_offers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);                      // "Eid weekend: double bumps"
            $table->string('pack', 30);                      // a key of funasia.billing.packs
            $table->unsignedTinyInteger('multiplier')->default(2);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('launch_offer_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('metro_id')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('launch_offer_grants');
        Schema::dropIfExists('seasonal_offers');
        Schema::dropIfExists('promo_redemptions');
        Schema::dropIfExists('promo_codes');
    }
};
