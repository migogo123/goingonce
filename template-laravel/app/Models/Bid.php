<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bid extends Model
{
    protected $table = 'bid';

    //the bid table has no created_at/updated_at columns
    public $timestamps = false;

    //the fields we fill when a user places a bid.
    protected $fillable = [
        'amount',
        'max_amount',
        'is_proxy',
        'id_auction',
        'id_bidder',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'max_amount' => 'integer',
            'timestamp' => 'datetime',
            'is_proxy' => 'boolean',
        ];
    }

    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class, 'id_auction');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(BidNotification::class, 'id_bid');
    }

    public function bidder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_bidder');
    }
}