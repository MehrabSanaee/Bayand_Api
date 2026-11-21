<?php

namespace Modules\Balon\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Balon\App\Models\BalonDocs;
// use Modules\Balon\Database\Factories\BalonFactory;

class Balon extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'balon_request';
    protected $fillable = [
        'user_id',
        'requested_credit',
        'payback_period',
        'monthly_cost',
        'monthly_installments',
        'income_amount',
        'shop_id',
        'step',
        'status',
        'reason',
        'cheque_reason',
        'need_correction',
        'check_serial',
        'balon_installment',
        'payment_installment',
        'total_payback',
        'validation_cost_pay',
        'infrastructure_cost_pay',
        'deleted',
        'bayand_confirm',
        'bayand_reason',

    ];

    /**
     * Get all documents associated with this balon request.
     */
    public function documents()
    {
        return $this->hasMany(BalonDocs::class, 'balon_request_id');
    }

    /**
     * Boot the model and add a global scope to exclude paid loans.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('excludeLoanPaid', function (Builder $query): void {
            $query->where('status', '!=', 'loan_paid')->where('deleted', 0);
        });
    }

    // protected static function newFactory(): BalonFactory
    // {
    //     // return BalonFactory::new();
    // }
}
