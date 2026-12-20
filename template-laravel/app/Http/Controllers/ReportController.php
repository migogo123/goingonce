<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\Report;
use App\Models\User;
use App\Support\TriggerError;
use Illuminate\Support\Facades\Gate;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    //the reasons the user can choose in the form
    public const REASONS = ['Fraud or scam', 'Fake or illegal item', 'Offensive content', 'Item not received', 'Other'];

    //R904 (US27): report an auction
    public function storeAuction(Request $request, Auction $auction): RedirectResponse
    {
        //not your own auction (ReportPolicy)
        Gate::authorize('reportAuction', [Report::class, $auction]);
    
        $validated = $this->validateReport($request);
    
        return $this->saveReport($validated, function (Report $report) use ($auction) {
            $report->auctions()->attach($auction->id);

            //US55: if the winner reports the auction while the credits are held,
            //the payment goes in dispute and an admin decides (BR14)
            $escrow = $auction->escrow;
            if ($escrow && $escrow->status === 'Held' && $auction->id_winner === Auth::guard('web')->id()) {
                $escrow->status = 'Disputed';
                $escrow->save();
            }
        }, redirect()->route('auctions.show', $auction));
    }

    //R905 (US27): report a user
    public function storeUser(Request $request, User $user): RedirectResponse
    {

        //not yourself, and the user is not deleted (ReportPolicy)
        Gate::authorize('reportUser', [Report::class, $user]);

        $validated = $this->validateReport($request);

        return $this->saveReport($validated, function (Report $report) use ($user) {
            $report->reportedUsers()->attach($user->id);
        }, redirect()->route('users.show', $user));
    }

    //check the reason (from the list) and the description
    private function validateReport(Request $request): array
    {
        return $request->validateWithBag('report', [
            'reason' => ['required', 'in:' . implode(',', self::REASONS)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    //save the report and the link to the auction or user together:
    //if one part fails, nothing is saved (transaction)
    private function saveReport(array $validated, callable $link, RedirectResponse $back): RedirectResponse
    {
        try {
            DB::transaction(function () use ($validated, $link) {
                $report = Report::create([
                    'reason' => $validated['reason'],
                    'description' => $validated['description'] ?? null,
                    'id_reporter' => Auth::guard('web')->id(),
                ]);
                $link($report);
            });
        } catch (QueryException $e) {
            //a trigger said no (for example: you cannot report yourself)
            return $back->withErrors(['report' => TriggerError::message($e)], 'report');
        }

        return $back->with('success', 'Thank you, an administrator will review your report.');
    }
}