<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;

use App\Models\Auction;

class WatchlistController extends Controller
{
    public function index(Request $request)
    {
        $auctions = $request->user()
            ->follows()
            ->with(['category', 'images'])
            ->withCount('bids')
            ->orderByRaw("CASE WHEN status = 'Active' THEN 0 ELSE 1 END")
            ->orderBy('end_date')
            ->get();

        return view('pages.watchlist', [
            'auctions' => $auctions,
        ]);
    }

    public function follow(Auction $auction, Request $request){
        Gate::authorize('follow',$auction);

        $auction->followers()->syncWithoutDetaching([$request->user()->id]);

        return response()->json([
                'watchlist' => [
                'id_users' => $request->user()->id,
                'id_auction' => $auction->id
                ],
                'following' =>true
        ], 201);
    }

    public function unfollow(Auction $auction, Request $request){
         $auction->followers()->detach([$request->user()->id]);

        return response()->json([
                'watchlist' => [
                'id_users' => $request->user()->id,
                'id_auction' => $auction->id
                ],
                'following' =>false
        ], 200);
    }
}
