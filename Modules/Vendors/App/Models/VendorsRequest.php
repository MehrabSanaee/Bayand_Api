<?php

namespace Modules\Vendors\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Vendors\Database\factories\VendorsRequestFactory;

class VendorsRequest extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'store_name',
        'agent_name',
        'agent_position',
        'contact_number',
        'email',
        'store_field',
        'store_address',
        'description',
        'status'
    ];
    protected $table = 'vendors_requests';
    
    protected static function newFactory(): VendorsRequestFactory
    {
        //return VendorsRequestFactory::new();
    }
}
