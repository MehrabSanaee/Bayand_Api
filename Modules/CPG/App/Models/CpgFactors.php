<?php

namespace Modules\CPG\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\CPG\Database\factories\CpgFactorsFactory;
use Modules\Vendors\App\Models\Vendors;

class CpgFactors extends Model
{
    use HasFactory;
    protected $table = 'cpg_factors';

    public function vendor()
    {
        return $this->belongsTo(Vendors::class, 'vendor_id', 'id');
    }

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];

    protected static function newFactory(): CpgFactorsFactory
    {
        //return CpgFactorsFactory::new();
    }
}
