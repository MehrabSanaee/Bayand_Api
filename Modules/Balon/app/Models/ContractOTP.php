<?php

namespace Modules\Balon\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\Balon\Database\Factories\ContractOTPFactory;

class ContractOTP extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];

    // protected static function newFactory(): ContractOTPFactory
    // {
    //     // return ContractOTPFactory::new();
    // }
}
