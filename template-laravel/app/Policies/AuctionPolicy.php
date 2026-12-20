<?php

namespace App\Policies;

use App\Models\Administrator;
use App\Models\Auction;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Authenticatable;

class AuctionPolicy
{
    // A auction can only be followed by auth users that aren't the owner and only while the auction is Active.
    public function follow(User $user, Auction $auction): bool
    {
        return $user->id !== $auction->id_owner && $auction->status==='Active';
    }

    // Drafts are only visible to their owner; admins are let through in the controller.
    public function view(?User $user, Auction $auction): bool
    {
        return $auction->status !== 'Draft' || $user?->id === $auction->id_owner;
    }

    public function create(User $user): Response
    {
        return $user->isBlocked()
            ? Response::deny('Your account is blocked and cannot create auctions.')
            : Response::allow();
    }

    public function update(User $user, Auction $auction): Response
    {
        return $this->manage($user, $auction, 'You are not authorized to edit this auction.');
    }

    public function delete(User $user, Auction $auction): Response
    {
        return $this->manage($user, $auction, 'You are not authorized to cancel or delete this auction.');
    }

    public function stop(Authenticatable $user, Auction $auction): bool
    {
        return $user instanceof Administrator;
    }

    public function remove(Authenticatable $user, Auction $auction): bool
    {
        return $user instanceof Administrator;
    }

    private function manage(User $user, Auction $auction, string $notOwnerMessage): Response
    {
        if ($user->id !== $auction->id_owner) {
            return Response::deny($notOwnerMessage);
        }

        return $user->isBlocked()
            ? Response::deny('Your account is blocked and cannot change auctions.')
            : Response::allow();
    }
}