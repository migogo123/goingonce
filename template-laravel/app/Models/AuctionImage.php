<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuctionImage extends Model
{
    // Nome real da tabela (o Laravel assumiria 'auction_images').
    protected $table = 'auction_image';

    // A tabela não tem created_at/updated_at.
    public $timestamps = false;

    protected $fillable = [
        'path',
        'id_auction',
    ];

    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class, 'id_auction');
    }
}