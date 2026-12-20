<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Escrow;
use App\Models\Report;
use App\Support\TriggerError;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportManagementController extends Controller
{
    private const REPORTS_PER_PAGE = 20;

    //R1006 (US55): the list of reports, filtered by status
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Report::class);

        $validated = $request->validate([
            'status' => ['nullable', 'in:Pending,Resolved,Dismissed'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $status = $validated['status'] ?? '';

        //load the reporter and what was reported, to avoid many queries (N+1)
        $reports = Report::with(['reporter', 'auctions.owner', 'auctions.escrow', 'reportedUsers'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderByDesc('date')
            ->paginate(self::REPORTS_PER_PAGE)
            ->withQueryString();

        return view('admin.reports.index', [
            'reports' => $reports,
            'status' => $status,
        ]);
    }

    //R1007 (US55): resolve or dismiss a pending report
    public function update(Request $request, Report $report): RedirectResponse
    {
        Gate::authorize('handle', $report);

        $validated = $request->validate([
            'status' => ['required', 'in:Resolved,Dismissed'],
        ]);

        //a report can be handled only once
        if ($report->status !== 'Pending') {
            return redirect()->route('admin.reports.index')
                ->withErrors(['report' => 'This report was already handled.']);
        }

        //save the new status and the admin who handled it (BR19)
        $report->status = $validated['status'];
        $report->id_handler = Auth::guard('admin')->id();
        $report->save();

        return redirect()->route('admin.reports.index')
            ->withSuccess('The report was ' . strtolower($validated['status']) . '.');
    }

    //R1008 (US55): resolve an escrow dispute (credits to the seller or back to the winner)
    public function resolveEscrow(Request $request, Escrow $escrow): RedirectResponse
    {
        Gate::authorize('resolve', $escrow);

        $validated = $request->validate([
            'status' => ['required', 'in:Released,Refunded'],
        ]);

        //only a disputed escrow can be resolved here (A7: redirect with an error)
        if ($escrow->status !== 'Disputed') {
            return redirect()->route('admin.reports.index')
                ->withErrors(['escrow' => 'This payment is not in dispute.']);
        }

                //one single update: it changes the row only if it is still Disputed
        //(this stops two admins from resolving the same dispute at the same time)
        try {
            $changed = Escrow::whereKey($escrow->getKey())
                ->where('status', 'Disputed')
                ->update([
                    'status' => $validated['status'],
                    'date_out' => now(),
                    'id_resolver' => Auth::guard('admin')->id(),
                ]);
        } catch (QueryException $e) {
            return redirect()->route('admin.reports.index')
                ->withErrors(['escrow' => TriggerError::message($e)]);
        }

        //0 rows changed: another admin already resolved it
        if ($changed === 0) {
            return redirect()->route('admin.reports.index')
                ->withErrors(['escrow' => 'This payment was already resolved by another admin.']);
        }

        $message = $validated['status'] === 'Released'
            ? 'The credits were released to the seller.'
            : 'The credits were refunded to the winner.';

        return redirect()->route('admin.reports.index')->withSuccess($message);
    }
}
