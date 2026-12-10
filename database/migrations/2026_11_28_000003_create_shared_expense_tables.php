<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Class diagram 3: ExpenseGroup, GroupMember, SharedExpense, ExpenseSplit, Settlement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('expense_groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();

            $table->unique(['group_id', 'user_id']);
        });

        Schema::create('shared_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('expense_groups')->cascadeOnDelete();
            $table->foreignId('paid_by_member_id')->constrained('group_members')->cascadeOnDelete();
            $table->string('title');
            $table->decimal('total_amount', 12, 2);
            $table->date('date');
            $table->enum('split_type', ['equal', 'exact', 'percent']);
            $table->timestamps();
        });

        Schema::create('expense_splits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->constrained('shared_expenses')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('group_members')->cascadeOnDelete();
            $table->decimal('share_amount', 12, 2);
            $table->timestamps();
        });

        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('expense_groups')->cascadeOnDelete();
            $table->foreignId('from_member_id')->constrained('group_members')->cascadeOnDelete();
            $table->foreignId('to_member_id')->constrained('group_members')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlements');
        Schema::dropIfExists('expense_splits');
        Schema::dropIfExists('shared_expenses');
        Schema::dropIfExists('group_members');
        Schema::dropIfExists('expense_groups');
    }
};
