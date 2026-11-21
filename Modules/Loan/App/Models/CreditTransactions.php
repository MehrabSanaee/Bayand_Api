<?php

namespace Modules\Loan\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Loan\Database\factories\CreditTransactionsFactory;

class CreditTransactions extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'credit_transactions';

    protected $fillable = [
        'credit_id',
        'amount',
        'type',
        'pay_for',
    ];

    public function userCredit()
    {
        return $this->belongsTo(UserCredit::class, 'credit_id');
    }

    protected static function newFactory(): CreditTransactionsFactory
    {
        //return CreditTransactionsFactory::new();
    }
}
