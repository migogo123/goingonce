<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\Rating;
use App\Support\TriggerError;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class RatingController extends Controller
{
    //R901 (US38): the winner rates the seller
    public function store(Request $request, Auction $auction): RedirectResponse
    {
        //only the winner of a closed auction, not blocked, only once (RatingPolicy)
        Gate::authorize('create', [Rating::class, $auction]);

        //check the score (1 to 5) and the comment
        $validated = $request->validateWithBag('rating', [
            'score' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'max:1000'],
        ]);

        //save the rating (the trigger TRG07 checks the rules again)
        try {
            Rating::create([
                'score' => $validated['score'],
                'comment' => $validated['comment'],
                'id_auction' => $auction->id,
                'id_reviewer' => Auth::guard('web')->id(),
            ]);
        } catch (QueryException $e) {
            //the trigger said no: show a clear message
            return redirect()->route('auctions.show', $auction)
                ->withErrors(['rating' => TriggerError::message($e)], 'rating');
        }

        return redirect()->route('auctions.show', $auction)
            ->with('success', 'Thank you for rating the seller!');
    }
}