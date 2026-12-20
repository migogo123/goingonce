<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;

class NotificationPolicy
{
    public function read(User $user, Notification $notification): bool
    {

        return $user->id===$notification->id_recipient;
    }
}
