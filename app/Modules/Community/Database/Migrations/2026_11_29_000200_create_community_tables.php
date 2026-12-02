<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "Going" / "Interested" on event ads.
        Schema::create('event_rsvps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('listing_id')->index(); // Listings module; no cross-module FK
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 12); // going | interested
            $table->unsignedTinyInteger('guests')->default(0);
            $table->timestamps();
            $table->unique(['listing_id', 'user_id']);
        });

        // Festivals and observances of every community, managed by staff.
        Schema::create('festivals', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('greeting', 120)->nullable(); // e.g. "Eid Mubarak"
            $table->date('starts_on')->index();
            $table->date('ends_on')->nullable();
            $table->json('communities'); // Hub\Support\Community keys
            $table->string('faith', 20)->nullable(); // 'muslim' for Islamic observances, null for national days
            $table->string('description', 500)->nullable();
            $table->boolean('date_confirmed')->default(false); // lunar dates move by a day; staff confirm nearer the time
            $table->timestamps();
        });

        // Community Q&A ("Ask the community").
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('topic', 20)->index();
            $table->string('title', 160);
            $table->string('slug', 160);
            $table->text('body')->nullable();
            $table->unsignedBigInteger('metro_id')->nullable()->index();
            $table->unsignedInteger('answers_count')->default(0);
            $table->unsignedBigInteger('accepted_answer_id')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->timestamps();
        });

        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->unsignedInteger('helpful_count')->default(0);
            $table->boolean('is_hidden')->default(false);
            $table->timestamps();
        });

        Schema::create('answer_votes', function (Blueprint $table) {
            $table->foreignId('answer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['answer_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answer_votes');
        Schema::dropIfExists('answers');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('festivals');
        Schema::dropIfExists('event_rsvps');
    }
};
