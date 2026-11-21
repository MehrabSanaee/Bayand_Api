<?php

namespace Modules\Loan\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\Loan\Database\Factories\ValidationRequestFactory;

class ValidationRequest extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'validation_request';
    protected $fillable = [
        'user_id',
        'phone',
        'national_id',
        'hash_code',
        'resend_num',
        'status',
        'report_code',
        'report_link',
        'created_at',
        'updated_at'
    ];

    // protected static function newFactory(): ValidationRequestFactory
    // {
    //     // return ValidationRequestFactory::new();
    // }
}
