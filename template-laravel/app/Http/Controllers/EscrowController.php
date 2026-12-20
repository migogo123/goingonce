<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\Escrow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class EscrowController extends Controller
{
    public function confirmReceipt(Auction $auction): RedirectResponse
    {
        //only the winner can confirm the receipt (EscrowPolicy)
        Gate::authorize('confirmReceipt', [Escrow::class, $auction]);

        if ($auction->status !== 'Closed') {
            return redirect()
                ->route('auctions.show', $auction)
                ->withErrors(['escrow' => 'Item receipt can only be confirmed for closed auctions.']);
        }

        $escrow = $auction->escrow;

        if (!$escrow) {
            return redirect()
                ->route('auctions.show', $auction)
                ->withErrors(['escrow' => 'No escrow record was found for this auction.']);
        }

        if ($escrow->status !== 'Held') {
            return redirect()
                ->route('auctions.show', $auction)
                ->withErrors(['escrow' => 'This escrow cannot be released because its current status is ' . $escrow->status . '.']);
        }

        $now = now();

        // TRG06 (validate_and_process_escrow) automaticamente cria a credit_transaction 'Payment' para o vendedor.
        $escrow->update([
            'status' => 'Released',
            'receipt_date' => $now,
            'date_out' => $now,
        ]);

        return redirect()
            ->route('auctions.show', $auction)
            ->with('success', 'Item receipt confirmed! The held credits have been released to the seller.');
    }
}