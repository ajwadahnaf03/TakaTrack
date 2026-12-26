<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One payment that reduces a loan (R11). */
class LoanRepayment extends Model
{
    protected $fillable = ['amount', 'date'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'date' => 'date',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(DebtLoan::class, 'loan_id');
    }
}
