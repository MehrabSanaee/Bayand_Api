<?php

namespace Modules\Loan\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Loan\Database\factories\DeleteRequestFactory;

class DeleteRequest extends Model
{
    use HasFactory;
    protected $table = 'deleted_requests';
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
        'check_series',
        'user_validation_id',
        'doc_send_type',
        'current_step',
        'confirmation_status',
    ];

    protected static function newFactory(): DeleteRequestFactory
    {
        //return DeleteRequestFactory::new();
    }
}
