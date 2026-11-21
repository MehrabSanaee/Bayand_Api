<?php

namespace Modules\Panel\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Panel\Database\factories\PhoneLogFactory;

class PhoneLog extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'phone_change_log';
    protected $fillable = ['user_id' , 'new_phone' , 'old_phone'];
    
    protected static function newFactory(): PhoneLogFactory
    {
        //return PhoneLogFactory::new();
    }
}
