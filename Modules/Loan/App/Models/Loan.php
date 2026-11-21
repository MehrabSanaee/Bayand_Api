<?php

namespace Modules\Loan\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Loan\Database\factories\LoanFactory;
use Modules\Vendors\App\Models\Vendors;

class Loan extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];

    protected static function newFactory(): LoanFactory
    {
        //return LoanFactory::new();
    }
    public function vendors()
    {
        return $this->belongsToMany(Vendors::class, 'vendors_loan', 'loan_id', 'vendor_id');
    }
}
