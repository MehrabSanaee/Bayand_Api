<?php

namespace Modules\Loan\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Loan\Database\factories\UserLoanFactory;

class UserLoan extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'user_loan';

    protected $fillable = [
        'user_id',
        'loan_id',
        'loan_request_id',
        'status',
        'paid_installments',
        'received_date',
        'received_amount',
        'finish_date',
        'credit_use_amount',
    ];

    public function loan()
    {
        return $this->belongsTo(Loan::class, 'loan_id', 'id');
    }

    public function loan_request()
    {
        return $this->belongsTo(LoanRequest::class, 'loan_request_id', 'id');
    }

    public function installments(){
        return $this->hasMany(Installment::class, 'user_loan_id', 'id');
    }

    protected static function newFactory(): UserLoanFactory
    {
        //return UserLoanFactory::new();
    }
}
