<?php

namespace Modules\Support\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Support\Database\factories\TicketsFactory;

class Tickets extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'department',
        'priority',
        'subject',
        'message',
    ];

    protected static function newFactory(): TicketsFactory
    {
        //return TicketsFactory::new();
    }
}
