<?php

namespace Modules\Loan\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\Loan\Database\Factories\ValidationRequestFactory;

class ValidationRequest extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];

    // protected static function newFactory(): ValidationRequestFactory
    // {
    //     // return ValidationRequestFactory::new();
    // }
}
