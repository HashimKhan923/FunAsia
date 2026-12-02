<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Event organisers' payout accounts (Stripe Connect Express). FunAsia never holds ticket money. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('connect_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('stripe_account_id', 64)->unique();
            $table->string('country', 2);
            $table->boolean('charges_enabled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('connect_accounts');
    }
};
