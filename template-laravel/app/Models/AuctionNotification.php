<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuctionNotification extends Model
{

    protected $table = 'auction_notification';

    public $timestamps = false;

    protected $primaryKey = 'id_notification';
    public $incrementing = false;

    protected $fillable = [
        'id_notification',
        'type',
        'id_auction',
    ];

    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class, 'id_auction');
    }

    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class, 'id_notification');
    }
}