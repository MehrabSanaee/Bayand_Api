<?php

namespace Modules\CPG\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Vendors\App\Models\Vendors;
// use Modules\CPG\Database\Factories\BayandFactorsFactory;

class BayandFactors extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'bayand_factors';
    protected $fillable = [
        'user_id' , 
        'vendor_id',
        'factor_amount',
        'factor_num',
        'loan_amount',
        'about',
        'file_id',
        'settlement_status',
        'pay_status',
        'pay_date'
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendors::class, 'vendor_id', 'id');
    }

    // protected static function newFactory(): BayandFactorsFactory
    // {
    //     // return BayandFactorsFactory::new();
    // }
} 