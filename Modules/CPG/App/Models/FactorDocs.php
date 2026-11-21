<?php

namespace Modules\CPG\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\CPG\Database\Factories\FactorDocsFactory;

class FactorDocs extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];

    // protected static function newFactory(): FactorDocsFactory
    // {
    //     // return FactorDocsFactory::new();
    // }
}
