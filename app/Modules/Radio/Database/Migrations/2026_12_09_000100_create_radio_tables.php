<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radio_stations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('stream', 500);
            $table->string('logo_path')->nullable();
            $table->string('genre', 80)->nullable();
            $table->string('description', 300)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('radio_shows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('radio_station_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('host', 120)->nullable();
            $table->json('days'); // ISO weekdays, 1 = Monday
            $table->string('starts_at', 5); // HH:MM in `timezone`
            $table->string('ends_at', 5);
            $table->string('timezone', 64)->default('America/Chicago');
            $table->string('description', 300)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('radio_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('radio_station_id')->nullable()->constrained()->nullOnDelete();
            $table->string('business_name', 120);
            $table->string('phone', 30);
            $table->string('website', 300)->nullable();
            $table->string('package', 40);
            $table->unsignedTinyInteger('weeks');
            $table->unsignedSmallInteger('spots_per_week');
            $table->string('voice', 10); // upload | studio
            $table->string('audio_path')->nullable();
            $table->text('script')->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->char('currency', 3);
            $table->unsignedInteger('amount_cents');
            $table->string('status', 20)->default('review')->index();
            $table->string('staff_note', 500)->nullable();
            $table->unsignedInteger('web_plays')->default(0);
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'starts_on', 'ends_on']);
        });

        // Proof of airing: what the studio logged, day by day.
        Schema::create('radio_airings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('radio_campaign_id')->constrained()->cascadeOnDelete();
            $table->date('aired_on');
            $table->unsignedSmallInteger('spots');
            $table->string('note', 200)->nullable();
            $table->foreignId('logged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radio_airings');
        Schema::dropIfExists('radio_campaigns');
        Schema::dropIfExists('radio_shows');
        Schema::dropIfExists('radio_stations');
    }
};
