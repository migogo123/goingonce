<?php

namespace App\Policies;

use App\Models\Administrator;
use App\Models\Auction;
use App\Models\Report;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

class ReportPolicy
{
    //US27 (R904): a user can report an auction that is not their own
    public function reportAuction(User $user, Auction $auction): bool
    {
        return $auction->id_owner !== $user->id;
    }

    //US27 (R905): a user can report another user who is not deleted
    public function reportUser(User $user, User $reported): bool
    {
        return $reported->id !== $user->id
            && ! $reported->is_deleted;
    }

    //US55 (R1006): only an admin can see the list of reports
    public function viewAny(Authenticatable $user): bool
    {
        return $user instanceof Administrator;
    }

    //US55 (R1007): only an admin can resolve or dismiss a report
    public function handle(Authenticatable $user, Report $report): bool
    {
        return $user instanceof Administrator;
    }
}