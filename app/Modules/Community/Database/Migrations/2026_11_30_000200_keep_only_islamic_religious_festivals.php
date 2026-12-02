<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Religious content is Islamic only: remove festivals of other faiths (and religious
 * folk festivals seeded without a faith). National and secular days stay.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('festivals')
            ->where(fn ($q) => $q->where(fn ($w) => $w->whereNotNull('faith')->where('faith', '!=', 'muslim'))
                ->orWhereIn('name', ['Lohri']))
            ->delete();
    }

    public function down(): void
    {
        // Deleted rows are not restored.
    }
};
