<?php

namespace Modules\Payment\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Payment\Database\factories\PaymentGatewayFactory;

class PaymentGateway extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'payment_gateway';
    protected $fillable = [
        'user_id',
        'auth',
        'amount',
        'type',
        'status',
        'description',
        'ref_id',
        'card_pan',
        'fee',
        'status_code'
    ];
    
    protected static function newFactory(): PaymentGatewayFactory
    {
        //return PaymentGatewayFactory::new();
    }
}
