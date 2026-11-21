<?php

namespace Modules\Balon\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\Balon\Database\Factories\BalonShopFactory;

class BalonShop extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];

    // protected static function newFactory(): BalonShopFactory
    // {
    //     // return BalonShopFactory::new();
    // }
}
