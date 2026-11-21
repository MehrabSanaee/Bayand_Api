<?php

namespace Modules\Loan\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Loan\Database\factories\UserCreditFactory;
use Modules\Panel\App\Models\User;

class UserCredit extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'user_credit';

    protected $fillable = [
        'user_loan_id',
        'user_id',
        'credit_received',
        'credit_amount',
        'received_date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function userLoan(){
        return $this->belongsTo(UserLoan::class);
    }

    public function creditTransactions()
    {
        return $this->hasMany(CreditTransactions::class, 'credit_id', 'id');
    }

    protected static function newFactory(): UserCreditFactory
    {
        //return UserCreditFactory::new();
    }
}
