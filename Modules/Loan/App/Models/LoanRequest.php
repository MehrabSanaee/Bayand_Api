<?php

namespace Modules\Loan\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Loan\Database\factories\LoanRequestFactory;
use Modules\Panel\App\Models\User;

class LoanRequest extends Model
{
    use HasFactory;

    protected $table = 'loan_request';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'loan_id',
        'request_amount',
        'confirmed_amount',
        'payback_time',
        'validation_cost_pay',
        'infrastructure_cost_pay',
        'check_series',
        'request_doc_id',
        'user_validation_id',
        'doc_send_type',
        'current_step',
        'confirmation_status',
        'reject_reason',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }

    public function user_validation(){
        return $this->belongsTo(UserValidation::class);
    }

    protected static function newFactory(): LoanRequestFactory
    {
        //return LoanRequestFactory::new();
    }
}
