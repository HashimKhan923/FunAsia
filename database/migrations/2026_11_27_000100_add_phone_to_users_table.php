<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phone verification is the first trust signal (master plan, section 5: verified badges).
 * The number is never shown publicly; only the "Phone verified" badge is.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email'); // E.164, e.g. +12145550147
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['phone']);
            $table->dropColumn(['phone', 'phone_verified_at']);
        });
    }
};
