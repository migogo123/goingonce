<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Notification extends Model
{
    protected $table = 'notification';

    public $timestamps = false;

    protected $fillable = [
        'is_read',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'is_read' => 'boolean',
        ];
    }

    public function auction_notification(): HasOne
    {
        return $this->hasOne(AuctionNotification::class, 'id_notification');
    }

    public function bid_notification(): HasOne
    {
        return $this->hasOne(BidNotification::class, 'id_notification');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_recipient');
    }

    public function type()
    {
        if ($this->bid_notification) return $this->bid_notification->type;
        return $this->auction_notification->type;
    }

    public function auction()
    {
        if ($this->bid_notification) return $this->bid_notification->bid->auction;
        return $this->auction_notification->auction;
    }

    public function winnerId()
    {
        $auction = $this->auction();
        if ($this->type() === 'Ended' && $this->id_recipient === $auction->id_owner)
            return $auction->id_winner;
        return null;
    }

    public function message()
    {
        $type = $this->type();

        switch ($type):

            case ("NewBid"):
                if ($this->id_recipient === $this->auction()->id_owner)
                    return $this->bid_notification->bid->bidder->name . " bid in your auction!";
                else
                    return $this->bid_notification->bid->bidder->name . " bid in an auction of your interest!";

            case ("Outbid"):
                return $this->bid_notification->bid->bidder->name . " outbid you!";

            case "Ended":
                $auction = $this->auction();
                if ($this->id_recipient === $auction->id_owner){
                    if ($auction->winner)
                        return 'Your auction "' . $auction->title . '" has ended. ' . $auction->winner->name . ' is the winner! Contact the buyer at ' .$auction->winner->email;
                    return 'Your auction "' . $auction->title . '" has ended without any bids.';
                }
                return 'The "' . $auction->title . '" auction has ended!';

            case ("Won"):
                return 'You won the "' . $this->auction()->title . '" auction! Contact the seller at ' . $this->auction()->owner->email;

            case ("EndingSoon"):
                $auction = $this->auction();
                if ($this->id_recipient === $auction->id_owner)
                    return 'Your auction "' . $auction->title . '" has less than one hour left.';
                return 'The "' . $auction->title . '" auction is ending soon!';

            case ("Stopped"):
                $auction = $this->auction();
                if ($this->id_recipient === $auction->id_owner) {
                    return 'Your auction "' . $auction->title . '" was stopped by an administrator.';
                }
                if ($auction->bids->contains('id_bidder', $this->id_recipient)) {
                    return 'The auction "' . $auction->title . '" you bid on was stopped by an administrator, and any held credit has been returned to your balance.';
                }
                return 'The auction "' . $auction->title . '" you were following was stopped by an administrator.';

            case ("Deleted"):
                return 'The auction "' . $this->auction()->title . '" that you were following was deleted and is no longer available.';

            default:
                return 'New notification.';

        endswitch;
    }
}