<?php

namespace Modules\Balon\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\Balon\Database\Factories\SmsLogsFactory;

class SmsLogs extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'balon_sms_logs';
    protected $fillable = [
        'balon_request_id',
        'text'
    ];

    // protected static function newFactory(): SmsLogsFactory
    // {
    //     // return SmsLogsFactory::new();
    // }
}
