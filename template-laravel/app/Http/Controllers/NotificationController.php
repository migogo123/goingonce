<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use App\Models\Notification;


class NotificationController extends Controller
{
    public function index(){
        $user= Auth::user();
        $notifications = $user->my_notifications()
            ->with(
                'auction_notification.auction.winner',
                'auction_notification.auction.owner',
                'auction_notification.auction.bids',
                'bid_notification.bid.bidder',
                'bid_notification.bid.auction'
            )
            ->get();
        return view('pages.notifications',
        [
            'user'=>$user,
            'notifications' =>$notifications
        ]);
    }

    public function countUnread(Request $request){

        return response()->json([
            "count"=>$request->user()->unreadNotificationsCount(),
        ],200);
    }

    public function markRead(Notification $notification){
        Gate::authorize('read',$notification);

        $notification->update(['is_read'=>true]);

        return response()->json([
            "count"=> Auth::user()->unreadNotificationsCount()
            ], 200);
    }

    public function markReadAll(Request $request){

        $request->user()->my_notifications()->where('is_read',false)->update(['is_read'=>true]);

        return response()->json([
            "count"=>Auth::user()->unreadNotificationsCount()
            ],200);
    }

}