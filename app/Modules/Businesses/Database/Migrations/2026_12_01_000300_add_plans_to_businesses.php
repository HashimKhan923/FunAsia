<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Business plans (master plan, section 10): Free / Pro (offers, insights) / Premium (placement). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('plan', 12)->default('free')->after('is_hidden');
            $table->timestamp('plan_until')->nullable()->after('plan');
            $table->string('offer', 160)->nullable()->after('plan_until'); // Pro and Premium: "10% off on Fridays"
        });

        // Daily page views, for the owner's insights.
        Schema::create('business_views', function (Blueprint $table) {
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('views')->default(0);
            $table->primary(['business_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_views');
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn(['plan', 'plan_until', 'offer']);
        });
    }
};
