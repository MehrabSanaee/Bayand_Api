<?php

namespace Modules\Support\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Support\Database\factories\TicketsRepliesFactory;

class TicketsReplies extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'ticket_id',
        'message'
    ];

    protected static function newFactory(): TicketsRepliesFactory
    {
        //return TicketsRepliesFactory::new();
    }
}
