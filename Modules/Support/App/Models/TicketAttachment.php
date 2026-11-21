<?php

namespace Modules\Support\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Support\Database\factories\TicketAttachmentFactory;

class TicketAttachment extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'tickets_attachment';
    protected $fillable = [
        'ticket_id',
        'ticket_reply_id',
        'path'
    ];

    protected static function newFactory(): TicketAttachmentFactory
    {
        //return TicketAttachmentFactory::new();
    }
}
