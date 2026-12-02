<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Super admin: member suspensions and bans, site settings, and the staff activity log. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('suspended_until')->nullable()->after('pro_until');
            $table->timestamp('banned_at')->nullable()->after('suspended_until');
            $table->string('moderation_note', 500)->nullable()->after('banned_at'); // why, shown to staff only
        });

        // Values staff change in /admin → Site settings, on top of config/funasia.php.
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 120)->unique(); // a config path, e.g. funasia.listings.free_live_ads
            $table->json('value');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Who changed what in the admin panel. Field names only, never their values.
        Schema::create('staff_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 40);               // created | updated | deleted | suspended | banned | refunded | ...
            $table->string('subject_type', 60)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('summary', 300);
            $table->json('fields')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_activities');
        Schema::dropIfExists('site_settings');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['suspended_until', 'banned_at', 'moderation_note']);
        });
    }
};
