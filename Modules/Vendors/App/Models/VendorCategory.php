<?php

namespace Modules\Vendors\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Vendors\Database\Factories\VendorCategoryFactory;

class VendorCategory extends Model
{
    protected $table = 'vendors_category';

    protected $fillable = [
        'name',
        'pic',
        'status',
    ];

    // رابطه یک‌به‌چند با جدول vendors
    public function vendors()
    {
        return $this->hasMany(Vendors::class, 'category_id');
    }
    protected static function factory(): VendorCategoryFactory
    {
        return VendorCategoryFactory::new();
    }
}
