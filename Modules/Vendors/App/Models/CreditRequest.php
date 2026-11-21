<?php

namespace Modules\Vendors\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Vendors\Database\factories\CreditRequestFactory;

class CreditRequest extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'credit_request';
    protected $fillable = [
        'org_name',
        'agent_name',
        'agent_position',
        'agent_contact',
        'email',
        'org_contact',
        'description',
        'status'
    ];
    
    
    protected static function newFactory(): CreditRequestFactory
    {
        //return CreditRequestFactory::new();
    }
}
