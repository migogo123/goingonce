<?php

namespace App\Policies;

use App\Models\Auction;
use App\Models\Question;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class QuestionPolicy
{
    // R902 (US57): any active user except the owner (BR18) and blocked users (BR12)
    public function create(User $user, Auction $auction): Response
    {
        if ($user->id === $auction->id_owner) {
            return Response::deny('You cannot ask questions on your own auction.');
        }

        if ($user->isBlocked()) {
            return Response::deny('Your account is blocked, so you cannot ask questions.');
        }

        return $auction->status === 'Active'
            ? Response::allow()
            : Response::deny('Questions can only be asked on active auctions.');
    }

    // R903 (US47): only the owner of the auction answers (BR18)
    public function answer(User $user, Question $question): Response
    {
        if ($user->id !== $question->auction->id_owner) {
            return Response::deny('Only the seller can answer questions.');
        }

        return $user->isBlocked()
            ? Response::deny('Your account is blocked, so you cannot answer questions.')
            : Response::allow();
    }
}
