<?php

namespace Modules\Vendors\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Vendors\Database\factories\VendorsFactory;
use Modules\Loan\App\Models\Loan;

class Vendors extends Model
{
    use HasFactory;

    protected $table = 'vendors';

    protected $fillable = [
        'name',
        'type',
        'category_id',
        'information',
        'representative_name',
        'representative_degree',
        'representative_phone',
        'email',
        'address',
        'phone',
        'website',
        'logo',
        'banner',
        'credit_limit',
        'off_percentage',
        'status',
    ];

    // رابطه یک‌به‌یک با جدول vendors_category
    public function category()
    {
        return $this->belongsTo(VendorCategory::class, 'category_id');
    }

    // رابطه چند‌به‌چند با جدول loans از طریق جدول واسطه vendors_loan
    public function loans()
    {
        return $this->belongsToMany(Loan::class, 'vendors_loan', 'vendor_id', 'loan_id')->using(VendorsLoan::class);
    }

    protected static function newFactory(): VendorsFactory
    {
        return VendorsFactory::new();
    }
}
