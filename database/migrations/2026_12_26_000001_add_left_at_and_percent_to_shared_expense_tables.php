<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * left_at: a member who leaves a group stays in the table, so old expenses keep their names.
 * percent: remembers what was typed for a percentage split, so the expense can be edited later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_members', function (Blueprint $table) {
            $table->timestamp('left_at')->nullable()->after('joined_at');
        });

        Schema::table('expense_splits', function (Blueprint $table) {
            $table->decimal('percent', 5, 2)->nullable()->after('share_amount');
        });
    }

    public function down(): void
    {
        Schema::table('group_members', fn (Blueprint $table) => $table->dropColumn('left_at'));
        Schema::table('expense_splits', fn (Blueprint $table) => $table->dropColumn('percent'));
    }
};
