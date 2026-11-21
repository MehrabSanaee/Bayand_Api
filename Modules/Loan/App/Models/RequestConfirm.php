<?php

namespace Modules\Loan\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Loan\Database\factories\RequestConfirmFactory;

class RequestConfirm extends Model
{
    use HasFactory;
    protected $table = 'request_confirm_date';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];

    protected static function newFactory(): RequestConfirmFactory
    {
        //return RequestConfirmFactory::new();
    }
}
