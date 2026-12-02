<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Boost credits: from Boost Packs, the monthly Plus bumps, the welcome Featured week,
 * the Featured results guarantee and referral rewards (earning strategy, steps 1–2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('product', 12);          // bump | highlight | feature
            $table->unsignedSmallInteger('remaining');
            $table->string('source', 12);           // pack | plus | welcome | guarantee | referral
            $table->foreignId('purchase_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
            $table->index(['user_id', 'product', 'expires_at']);
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->timestamp('guarantee_checked_at')->nullable()->after('canceled_at');
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn('guarantee_checked_at');
        });
        Schema::dropIfExists('credits');
    }
};
