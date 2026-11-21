<?php

namespace Modules\Balon\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\Balon\Database\Factories\ContractOTPFactory;

class ContractOTP extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'contract_otp';
    protected $fillable = ['user_id' , 'otp'];

    // protected static function newFactory(): ContractOTPFactory
    // {
    //     // return ContractOTPFactory::new();
    // }
}
