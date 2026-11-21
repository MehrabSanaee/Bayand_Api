<?php

namespace Modules\Panel\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Panel\Database\factories\UserLoginLogFactory;

class UserLoginLog extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        "user_id",
        "ip_address",
        "user_agent",
        "status",
        "error",
        "failed_attempts",
        "last_failed_login",
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

//    protected static function newFactory(): UserLoginLogFactory
//    {
//        //return UserLoginLogFactory::new();
//    }
}
