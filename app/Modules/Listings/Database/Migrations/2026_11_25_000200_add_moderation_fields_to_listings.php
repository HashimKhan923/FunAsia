<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Moderation queue (master plan, sections 7 and 9): when an ad entered review,
 * and what the automatic pre-screen flagged for the moderator.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable()->after('status');
            $table->json('moderation_flags')->nullable()->after('submitted_at');

            $table->index(['status', 'submitted_at']);
        });

        Schema::table('listing_status_changes', function (Blueprint $table) {
            // App\Modules\Listings\Enums\RejectionReason when a moderator takes an ad down.
            $table->string('reason_code', 30)->nullable()->after('reason');
        });
    }

    public function down(): void
    {
        Schema::table('listing_status_changes', function (Blueprint $table) {
            $table->dropColumn('reason_code');
        });

        Schema::table('listings', function (Blueprint $table) {
            $table->dropIndex(['status', 'submitted_at']);
            $table->dropColumn(['submitted_at', 'moderation_flags']);
        });
    }
};
