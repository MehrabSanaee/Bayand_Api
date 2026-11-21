<?php

namespace Modules\Balon\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Balon\App\Models\Balon;
// use Modules\Balon\Database\Factories\BalonDocsFactory;

class BalonDocs extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $table = 'balon_docs';
    protected $fillable = [
        'balon_request_id',
        'user_id',
        'type',
        'uuid',
        'file',
        'local_file',
    ];

    /**
     * Get the balon request that owns this document.
     */
    public function balonRequest()
    {
        return $this->belongsTo(Balon::class, 'balon_request_id');
    }

    // protected static function newFactory(): BalonDocsFactory
    // {
    //     // return BalonDocsFactory::new();
    // }
}
