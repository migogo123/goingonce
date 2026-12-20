<?php

namespace App\Policies;

use App\Models\Auction;
use App\Models\User;

class RatingPolicy
{
    //US38: who can rate the seller of an auction
    public function create(User $user, Auction $auction): bool
    {
        return $auction->status === 'Closed'          //the auction is closed
            && $auction->id_winner === $user->id     //the user is the winner
            && ! $user->isBlocked()                  //the user is not blocked
            && ! $auction->rating()->exists();       //the sale is not rated yet
    }
}
