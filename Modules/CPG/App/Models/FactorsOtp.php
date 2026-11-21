<?php

namespace Modules\CPG\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\CPG\Database\Factories\FactorsOtpFactory;

class FactorsOtp extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'bayand_factor_otp';
    protected $fillable = [
        'bayand_factor_id',
        'user_id',
        'otp'
    ];

    // protected static function newFactory(): FactorsOtpFactory
    // {
    //     // return FactorsOtpFactory::new();
    // }
}
