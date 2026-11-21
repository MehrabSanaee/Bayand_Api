<?php

namespace Modules\Panel\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Panel\Database\factories\UserApiFactory;

class UserApi extends Model
{
    use HasFactory;
    protected $table = 'user_api';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'firstName',
        'lastName',
        'fatherName',
        'gender',
        'birthDate',
        'shenasnameSeri',
        'shenasnameSerial',
        'shenasnamehNumber',
        'deathStatus',

    ];

    protected static function newFactory(): UserApiFactory
    {
        //return UserApiFactory::new();
    }
}
