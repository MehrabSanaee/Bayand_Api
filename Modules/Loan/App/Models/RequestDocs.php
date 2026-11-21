<?php

namespace Modules\Loan\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Loan\Database\factories\RequestDocsFactory;

class RequestDocs extends Model
{
    use HasFactory;
    protected $table = 'loan_request_docs';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'request_id',
        'type',
        'path'
    ];

    protected static function newFactory(): RequestDocsFactory
    {
        //return RequestDocsFactory::new();
    }
}
