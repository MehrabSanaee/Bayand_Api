<?php

namespace Modules\Loan\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Loan\Database\factories\UserValidationFactory;
use Modules\Panel\App\Models\User;

class UserValidation extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'user_validation';

    protected $fillable = [
        'user_id',
        'score',
        'rank',
        'file',
        'confirm',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected static function newFactory(): UserValidationFactory
    {
        //return UserValidationFactory::new();
    }
}
