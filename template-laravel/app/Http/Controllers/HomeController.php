<?php

namespace App\Http\Controllers;

use App\Models\Auction; 
use Illuminate\View\View;

class HomeController extends Controller
{

    //R201: runs when someone opens the home page.
    //gets the active auctions ending soon and the most recent ones
    //from the database, and passes both lists to the home page view.
    public function index():View
    {
        //Ending soon: the active auctions that haven't ended yet,
        //ordered by end date, closest first. At most 9.
        $endingSoon = Auction::with(['images', 'category'])
            ->withCount('bids')
            ->where('status', 'Active')
            ->where('end_date', '>', now())
            ->orderBy('end_date')
            ->take(9)
            ->get();

        //Most recent: the active auctions that haven't ended yet,
        // ordered by start date, newest first. At most 9.
        $recent = Auction::with(['images', 'category'])
        ->withCount('bids')
            ->where('status', 'Active')
            ->where('end_date', '>', now())
            ->orderByDesc('start_date')
            ->take(9)
            ->get();

        //pass both lists to the home page view, which will show them.
        return view('pages.home', [
            'endingSoon' => $endingSoon,
            'recent' => $recent,
        ]);
    }
}
