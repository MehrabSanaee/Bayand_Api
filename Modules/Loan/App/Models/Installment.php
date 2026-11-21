<?php

namespace Modules\Loan\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Loan\Database\factories\InstallmentFactory;

class Installment extends Model
{
    use HasFactory;

    protected $table = 'installments';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_loan_id',
        'amount',
        'due_date',
        'payment_date',
        'status',
    ];

    public function userLoan()
    {
        return $this->belongsTo(UserLoan::class, 'user_loan_id', 'id');
    }

    protected static function newFactory(): InstallmentFactory
    {
        //return InstallmentFactory::new();
    }
}
