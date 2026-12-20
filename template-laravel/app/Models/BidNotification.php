<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BidNotification extends Model
{

    protected $table = 'bid_notification';

    public $timestamps = false;

    protected $primaryKey = 'id_notification';
    public $incrementing = false;

    protected $fillable = [
        'id_notification',
        'type',
        'id_bid',
    ];

    public function bid(): BelongsTo
    {
        return $this->belongsTo(Bid::class, 'id_bid');
    }

    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class, 'id_notification');
    }
}