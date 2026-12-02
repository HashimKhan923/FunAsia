<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per boost bought or plan subscribed. Stripe is the source of truth for
        // money; this table mirrors what was bought and whether it has been applied.
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);           // boost | plan
            $table->string('product', 20);        // bump | highlight | feature | pro | premium
            $table->string('subject_type', 12);   // listing | business
            $table->unsignedBigInteger('subject_id');
            $table->string('subject_label', 200);
            $table->unsignedInteger('amount_cents');
            $table->string('currency', 3);
            $table->string('status', 12)->default('pending')->index(); // pending | paid | canceled | failed
            $table->string('provider', 10);       // stripe | test
            $table->string('checkout_ref', 255)->nullable()->unique();
            $table->string('subscription_ref', 255)->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamp('renews_at')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
