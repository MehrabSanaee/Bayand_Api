<?php

namespace Modules\Balon\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\Balon\Database\Factories\BalonReasonLogsFactory;

class BalonReasonLogs extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'balon_reason_logs';
    protected $fillable = [
        'balon_request_id',
        'reason',
    ];

    // protected static function newFactory(): BalonReasonLogsFactory
    // {
    //     // return BalonReasonLogsFactory::new();
    // }
}
