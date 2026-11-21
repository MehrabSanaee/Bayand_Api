<?php

namespace Modules\Panel\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Panel\Database\factories\UserCardsFactory;

class UserCards extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];
    
    protected static function newFactory(): UserCardsFactory
    {
        //return UserCardsFactory::new();
    }
}
