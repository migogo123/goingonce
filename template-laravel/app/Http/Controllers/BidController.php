<?php

namespace App\Http\Controllers;

use App\Models\Bid;
use App\Models\Auction;
use App\Support\TriggerError;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BidController extends Controller
{
    //R301 (US21 & US24): decides if a bid (manual or proxy/auto-bid) on an auction is accepted or not.
    //it is called with AJAX and answers in JSON.
    public function store(Request $request, Auction $auction): JsonResponse
    {
        //owner or blocked user -> 403 here, before touching the database
        Gate::authorize('create', [Bid::class, $auction]);

        //1) find the auction the bid refers to (done by Laravel: if it doesn't exist -> 404)
        //2) check the amount: required, an integer, at least 1 credit (if not -> 422)
        $validated = $request->validate([
            'amount'     => ['required', 'integer', 'min:1'],
            'is_proxy'   => ['nullable', 'boolean'],
            'max_amount' => ['nullable', 'integer', 'min:1', 'required_if:is_proxy,true,1'],
        ], [
            'max_amount.required_if' => 'Please enter a maximum auto-bid limit.',
        ]);

        $isProxy = (bool) ($validated['is_proxy'] ?? false);
        $amount = (int) $validated['amount'];
        $maxAmount = $isProxy ? (int) $validated['max_amount'] : null;

        if ($isProxy && $maxAmount < $amount) {
            return response()->json([
                'message' => 'Maximum auto-bid amount must be greater than or equal to your initial bid.',
                'errors' => ['max_amount' => ['Maximum auto-bid amount must be at least ' . $amount . ' credits.']],
            ], 422);
        }

        $user = Auth::user();

        if ($isProxy && $user->balance < $maxAmount) {
            return response()->json([
                'message' => 'Insufficient credit balance to cover your maximum auto-bid limit.',
                'errors' => ['max_amount' => ['Your balance (' . $user->balance . ' credits) is lower than your max auto-bid (' . $maxAmount . ' credits).']],
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($amount, $maxAmount, $isProxy, $auction, $user) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');

                // Find the current highest bid before placing the new one
                $prevTopBid = Bid::where('id_auction', $auction->id)
                    ->orderByDesc('amount')
                    ->orderBy('timestamp')
                    ->first();

                $hasPrevProxy = $prevTopBid && $prevTopBid->is_proxy && $prevTopBid->max_amount !== null;

                // Case A: Previous leader has an active proxy bid (and it's a different user)
                if ($hasPrevProxy && $prevTopBid->id_bidder !== $user->id) {
                    $prevMax = (int) $prevTopBid->max_amount;
                    $challengerMax = $isProxy ? $maxAmount : $amount;

                    if ($challengerMax <= $prevMax) {
                        // Challenger cannot beat the existing proxy limit:
                        // 1) Record challenger's bid up to their ceiling (challengerMax)
                        $challengerBid = Bid::create([
                            'amount'     => $challengerMax,
                            'max_amount' => $isProxy ? $maxAmount : null,
                            'is_proxy'   => $isProxy,
                            'id_auction' => $auction->id,
                            'id_bidder'  => $user->id,
                        ]);

                        // 2) Existing proxy leader automatically counters by min_increment (capped at prevMax)
                        $counterAmount = min($prevMax, $challengerMax + $auction->min_increment);
                        $autoBid = Bid::create([
                            'amount'     => $counterAmount,
                            'max_amount' => $prevMax,
                            'is_proxy'   => true,
                            'id_auction' => $auction->id,
                            'id_bidder'  => $prevTopBid->id_bidder,
                        ]);

                        return [
                            'final_bid' => $autoBid,
                            'auto_outbid' => true,
                        ];
                    } else {
                        // Challenger beats the existing proxy limit (challengerMax > prevMax):
                        // If challenger's opening amount wasn't already above prevMax, defend up to prevMax first
                        if ($amount <= $prevMax) {
                            if ($prevMax >= $prevTopBid->amount + $auction->min_increment) {
                                Bid::create([
                                    'amount'     => $prevMax,
                                    'max_amount' => $prevMax,
                                    'is_proxy'   => true,
                                    'id_auction' => $auction->id,
                                    'id_bidder'  => $prevTopBid->id_bidder,
                                ]);
                            }

                            $winningAmount = min($challengerMax, $prevMax + $auction->min_increment);
                            $winningBid = Bid::create([
                                'amount'     => $winningAmount,
                                'max_amount' => $isProxy ? $maxAmount : null,
                                'is_proxy'   => $isProxy,
                                'id_auction' => $auction->id,
                                'id_bidder'  => $user->id,
                            ]);

                            return [
                                'final_bid' => $winningBid,
                                'auto_outbid' => false,
                            ];
                        }
                    }
                }

                // Case B: Standard placement (no competing proxy or opening bid already beat prevMax)
                $bid = Bid::create([
                    'amount'     => $amount,
                    'max_amount' => $maxAmount,
                    'is_proxy'   => $isProxy,
                    'id_auction' => $auction->id,
                    'id_bidder'  => $user->id,
                ]);

                return [
                    'final_bid' => $bid,
                    'auto_outbid' => false,
                ];
            });
        } catch (\PDOException $e) {
            $sqlState = (string) $e->getCode();

            if ($sqlState === '40001') {
                return response()->json([
                    'message' => 'Another bid was accepted first. Check the new price and try again.',
                ], 409);
            }

            //a trigger refused the bid (for example: amount too low, not enough credits)
            if (TriggerError::is($e)) {
                $message = TriggerError::message($e);

                //owner (BR03) or blocked user (BR12) (403), other rules (422)
                $status = in_array(TriggerError::rule($e), ['BR03', 'BR12'], true) ? 403 : 422;

                return response()->json([
                    'message' => $message,
                    'errors' => ['amount' => [$message]],
                ], $status);
            }

            throw $e;
        }

        $finalBid = $result['final_bid'];
        $finalBid->refresh();
        $finalBid->load('bidder');
        $auction->refresh();
        $user->refresh();

        return response()->json([
            'bid' => [
                'id' => $finalBid->id,
                'amount' => $finalBid->amount,
                'is_proxy' => $finalBid->is_proxy,
                'timestamp' => $finalBid->timestamp->toIso8601String(),
                'bidder' => [
                    'id' => $finalBid->bidder->id,
                    'name' => $finalBid->bidder->name,
                ],
            ],
            'auto_outbid' => $result['auto_outbid'],
            'current_price' => $auction->current_price,
            'end_date' => $auction->end_date->toIso8601String(),
            'bid_count' => $auction->bids()->count(),
            'balance' => $user->balance,
        ], 201);
    }

    public function index(Auction $auction)
    {
        return response()->json([
            'auction' => $auction->id,
            'code' => 302,
        ]);
    }
}