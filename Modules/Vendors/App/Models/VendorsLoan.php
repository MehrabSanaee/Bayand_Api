<?php

namespace Modules\Vendors\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Vendors\Database\factories\VendorsLoanFactory;
use Modules\Vendors\App\Models\Vendors;
use Modules\Loan\App\Models\Loan;

class VendorsLoan extends Model
{
    protected $table = 'vendors_loan';

    protected $fillable = [
        'vendor_id',
        'loan_id',
        'status', // اضافه کردن فیلد status اگر لازم است
    ];

    // رابطه با مدل Vendor
    public function vendor()
    {
        return $this->belongsTo(Vendors::class, 'vendor_id');
    }

    // رابطه با مدل Loan
    public function loan()
    {
        return $this->belongsTo(Loan::class, 'loan_id');
    }

    protected static function newFactory(): VendorsLoanFactory
    {
        return VendorsLoanFactory::new();
    }
}
