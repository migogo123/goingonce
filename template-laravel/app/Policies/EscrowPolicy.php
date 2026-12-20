<?php

namespace App\Policies;

use App\Models\Administrator;
use App\Models\Auction;
use App\Models\Escrow;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

class EscrowPolicy
{
    //US55 (R1008): only an admin can resolve an escrow dispute
    public function resolve(Authenticatable $user, Escrow $escrow): bool
    {
        return $user instanceof Administrator;
    }

    //only the winner of the auction can confirm that the item arrived
    public function confirmReceipt(Authenticatable $user, Auction $auction): bool
    {
        return $user instanceof User && $auction->id_winner === $user->id;
    }
}