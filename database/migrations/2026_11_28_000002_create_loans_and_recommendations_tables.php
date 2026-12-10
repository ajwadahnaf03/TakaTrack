<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Class diagram 2: DebtLoan, LoanRepayment, Recommendation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('debt_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('person_name');
            $table->enum('direction', ['lent', 'borrowed']);
            $table->decimal('principal', 12, 2);
            $table->date('due_date')->nullable();
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('loan_repayments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('debt_loans')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('date');
            $table->timestamps();
        });

        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('month', 7); // YYYY-MM
            $table->string('type');     // overspent_category, goal_behind, high_share
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendations');
        Schema::dropIfExists('loan_repayments');
        Schema::dropIfExists('debt_loans');
    }
};
