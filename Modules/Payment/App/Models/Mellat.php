<?php

namespace Modules\Payment\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Mellat extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'mellat_payments';
    protected $fillable = [
        'user_id',
        'order_id',
        'ref_id',
        'amount',
        'type',
        'status',
        'description',
        'sale_reference_id',
        'res_code',
        'status_code',
        'additional_data'
    ];
    
    protected $casts = [
        'amount' => 'integer',
        'status' => 'boolean',
    ];
}
