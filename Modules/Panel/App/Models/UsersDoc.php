<?php

namespace Modules\Panel\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Panel\Database\factories\UsersDocFactory;

class UsersDoc extends Model
{
    use HasFactory;
    protected $table = 'users_docs';


    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'type',
        'path',
        'status'
    ];

    protected static function newFactory(): UsersDocFactory
    {
        //return UsersDocFactory::new();
    }
}
