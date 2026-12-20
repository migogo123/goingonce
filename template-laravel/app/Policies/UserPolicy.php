<?php

namespace App\Policies;

use App\Models\Administrator;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Authenticatable;

class UserPolicy
{
    /**
     * Determine whether the user has owner perks: edit profile, view his auctions, view balance and buttons to edit and view auctions.
     */
    public function owner(User $user, User $model): bool
    {
        return $user->is($model);
    }

    public function viewAny(Authenticatable $user): bool
    {
        return $user instanceof Administrator;
    }

    public function view(Authenticatable $user, User $model): bool
    {
        return $user instanceof Administrator;
    }

    public function update(Authenticatable $user, User $model): Response
    {
        if (! ($user instanceof Administrator)) {
            return Response::deny();
        }

        return $model->is_deleted
            ? Response::denyAsNotFound()
            : Response::allow();
    }

    // US52: só o admin bloqueia e desbloqueia; uma conta apagada já não existe para isto (404)
    public function block(Authenticatable $user, User $model): Response
    {
        return $this->update($user, $model);
    }

    public function unblock(Authenticatable $user, User $model): Response
    {
        return $this->update($user, $model);
    }

    // US53: only the admin can delete an account; a deleted account cannot be deleted again (404)
    public function delete(Authenticatable $user, User $model): Response
    {
        return $this->update($user, $model);
    }
}
