<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Recruiter, Landlord and Dealer packs (earning strategy, step 3). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('pro_plan', 12)->nullable();   // recruiter | landlord | dealer
            $table->timestamp('pro_until')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['pro_plan', 'pro_until']);
        });
    }
};
