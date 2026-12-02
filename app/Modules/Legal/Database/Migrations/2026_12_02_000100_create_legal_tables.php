<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // CASL / CAN-SPAM: marketing email only with express opt-in, recorded with its time.
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('marketing_opt_in_at')->nullable();
        });

        // DMCA 512(c)(3) notices from the copyright form.
        Schema::create('copyright_notices', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 160);
            $table->string('phone', 30)->nullable();
            $table->string('address', 300);
            $table->string('work', 1000);         // the copyrighted work
            $table->text('urls');                 // where it appears on FunAsia, one per line
            $table->string('signature', 120);     // typed full name
            $table->string('status', 12)->default('open')->index(); // open | removed | rejected
            $table->string('resolution', 255)->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('copyright_notices');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('marketing_opt_in_at');
        });
    }
};
