<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Remembers the day of the month a rule or bill was set up for. Without it, something due on
 * the 31st would move to the 28th in February and then stay on the 28th for good.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recurring_rules', function (Blueprint $table) {
            $table->unsignedTinyInteger('repeat_day')->nullable()->after('next_run');
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->unsignedTinyInteger('repeat_day')->nullable()->after('repeat');
        });
    }

    public function down(): void
    {
        Schema::table('recurring_rules', fn (Blueprint $table) => $table->dropColumn('repeat_day'));
        Schema::table('bills', fn (Blueprint $table) => $table->dropColumn('repeat_day'));
    }
};
