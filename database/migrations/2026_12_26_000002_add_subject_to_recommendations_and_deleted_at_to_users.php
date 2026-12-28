<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * subject: which category or goal a recommendation is about, so it is updated instead of added twice.
 * deleted_at: set when the admin deletes someone whose name must stay in shared group history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recommendations', function (Blueprint $table) {
            $table->string('subject', 40)->default('')->after('type');
            $table->unique(['user_id', 'month', 'type', 'subject']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('deleted_at')->nullable()->after('is_blocked');
        });
    }

    public function down(): void
    {
        Schema::table('recommendations', function (Blueprint $table) {
            // MySQL needs an index for the user_id foreign key before the unique one can go.
            $table->index('user_id');
            $table->dropUnique(['user_id', 'month', 'type', 'subject']);
            $table->dropColumn('subject');
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('deleted_at'));
    }
};
