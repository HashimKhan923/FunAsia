<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Request-a-quote leads (earning strategy, step 4): a member describes a job once; up to
 * 3 verified businesses nearby pay to unlock the contact details the member chose to share.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quote_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('category', 20)->index();
            $table->unsignedBigInteger('city_id');
            $table->unsignedBigInteger('metro_id')->nullable();
            $table->string('country_code', 2);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->text('details');
            $table->string('timing', 60)->nullable();      // "This week", "Before Eid"
            $table->string('contact_name', 80);
            $table->string('contact_email', 160);
            $table->string('contact_phone', 30)->nullable();
            $table->string('status', 10)->default('open')->index(); // open | closed
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });

        Schema::create('lead_unlocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // the business owner
            $table->unsignedInteger('price_cents');
            $table->string('currency', 3);
            $table->string('paid_with', 10)->nullable();   // purchase | credit; null = not paid yet
            $table->timestamp('unlocked_at')->nullable();
            $table->timestamp('spam_reported_at')->nullable();
            $table->string('spam_note', 255)->nullable();
            $table->timestamp('spam_resolved_at')->nullable();
            $table->boolean('refunded')->default(false);
            $table->timestamps();
            $table->unique(['quote_request_id', 'business_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_unlocks');
        Schema::dropIfExists('quote_requests');
    }
};
