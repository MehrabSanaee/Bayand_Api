<?php

namespace Modules\Panel\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Panel\Database\factories\LastOtpFactory;

class LastOtp extends Model
{
    use HasFactory;

    /**
     * The at
     * tributes that are mass assignable.
     */
    protected $table = 'last_otp';
    protected $fillable = ['phone' , 'last_otp'];
    
    
    protected static function newFactory()
    {
        //return LastOtpFactory::new();
    }
}
