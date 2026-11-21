<?php

namespace Modules\Panel\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Panel\Database\factories\UserAddressFactory;

class UserAddress extends Model
{
    use HasFactory;
    protected $table = 'users_address';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'province',
        'city',
        'postal_code',
        'street',
        'No',
        'unit',
        'status',
    ];

    protected static function newFactory(): UserAddressFactory
    {
        //return UserAddressFactory::new();
    }
}
