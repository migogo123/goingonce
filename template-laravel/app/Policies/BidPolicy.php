<?php

namespace App\Policies;

use App\Models\Auction;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BidPolicy
{
    public function create(User $user, Auction $auction): Response
    {
        if ($user->id === $auction->id_owner) {
            return Response::deny('You cannot bid on your own auction.');
        }

        return $user->isBlocked()
            ? Response::deny('Your account is blocked and cannot place bids.')
            : Response::allow();
    }
}
