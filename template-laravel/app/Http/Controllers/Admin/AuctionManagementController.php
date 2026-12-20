<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AuctionManagementController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $allowedStatuses = ['Draft', 'Active', 'Closed', 'Cancelled', 'Stopped'];
        if (!in_array($status, $allowedStatuses, true)) {
            $status = '';
        }

        $query = Auction::with(['owner', 'winner', 'category', 'stoppedBy'])
            ->withCount('bids')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'ILIKE', '%' . $search . '%')
                    ->orWhereHas('owner', function ($ownerQuery) use ($search) {
                        $ownerQuery->where('name', 'ILIKE', '%' . $search . '%')
                            ->orWhere('email', 'ILIKE', '%' . $search . '%');
                    });
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $auctions = $query->paginate(15)->withQueryString();

        $expiredActiveCount = Auction::where('status', 'Active')
            ->where('end_date', '<=', now())
            ->count();

        return view('admin.auctions.index', [
            'auctions' => $auctions,
            'search' => $search,
            'status' => $status,
            'expiredActiveCount' => $expiredActiveCount,
        ]);
    }

    public function updateStatus(Request $request, Auction $auction): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:Active,Closed'],
        ]);

        $targetStatus = $validated['status'];

        if ($targetStatus === 'Closed') {
            if ($auction->status !== 'Active') {
                return back()->withErrors(['status' => 'Only Active auctions can be closed.']);
            }

            if ($auction->end_date && $auction->end_date->isFuture()) {
                return back()->withErrors(['status' => 'Cannot close an active auction before its end date has passed.']);
            }

            // TRG05 define o vencedor (se houver bids) e cria escrow; TRG11 envia notificações 'Ended' / 'Won'.
            $auction->update(['status' => 'Closed']);

            return back()->with('success', 'Auction "' . $auction->title . '" has been closed.');
        }

        if ($targetStatus === 'Active') {
            if ($auction->status !== 'Stopped') {
                return back()->withErrors(['status' => 'Only Stopped auctions can be reactivated here.']);
            }

            if ($auction->end_date && $auction->end_date->isPast()) {
                return back()->withErrors(['status' => 'Cannot reactivate a stopped auction whose end date has already passed.']);
            }

            if ($auction->images()->count() < 1) {
                return back()->withErrors(['status' => 'An active auction must have at least 1 image.']);
            }

            $auction->update([
                'status' => 'Active',
                'id_stopped_by' => null,
            ]);

            return back()->with('success', 'Auction "' . $auction->title . '" has been reactivated.');
        }

        return back();
    }

    public function closeExpired(): RedirectResponse
    {
        Artisan::call('auctions:close');

        return back()->with('success', 'Expired active auctions processed and closed.');
    }

    /**
     * US54: Parar (suspender) um leilão ativo por violação das regras da plataforma.
     */
    public function stop(Auction $auction): RedirectResponse
    {
        Gate::authorize('stop', $auction);

        if ($auction->status !== 'Active') {
            return back()->withErrors(['status' => 'Only Active auctions can be stopped.']);
        }

        $adminId = Auth::guard('admin')->id();

        // TRG05 reembolsa automaticamente o licitante líder; TRG11 envia o alerta 'Stopped'.
        $auction->update([
            'status' => 'Stopped',
            'id_stopped_by' => $adminId,
        ]);

        return back()->with('success', 'Auction "' . $auction->title . '" has been stopped.');
    }

    /**
     * US54: Remover um leilão que viole as regras da plataforma.
     */
    public function remove(Auction $auction): RedirectResponse
    {
        Gate::authorize('remove', $auction);

        if (!in_array($auction->status, ['Draft', 'Active', 'Stopped'], true)) {
            return back()->withErrors(['status' => 'Only Draft, Active, or Stopped auctions can be removed.']);
        }

        $adminId = Auth::guard('admin')->id();
        $title = $auction->title;

        // Se for um rascunho (Draft) sem licitações, elimina fisicamente o registo e as imagens.
        if ($auction->status === 'Draft' && !$auction->bids()->exists()) {
            $filesToDelete = [];

            DB::transaction(function () use ($auction, &$filesToDelete) {
                foreach ($auction->images as $img) {
                    $filesToDelete[] = $img->path;
                    $img->delete();
                }

                $auction->delete();
            });

            foreach ($filesToDelete as $filePath) {
                if (!str_starts_with($filePath, 'http')) {
                    Storage::disk('public')->delete($filePath);
                }
            }

            return redirect()
                ->route('admin.auctions.index')
                ->with('success', 'Draft auction "' . $title . '" has been permanently removed.');
        }

        DB::transaction(function () use ($auction, $adminId) {
            // Se estiver Active com licitações, passa primeiro por Stopped para o TRG05 devolver o crédito retido.
            if ($auction->status === 'Active' && $auction->bids()->exists()) {
                $auction->update([
                    'status' => 'Stopped',
                    'id_stopped_by' => $adminId,
                ]);
            }

            // Marca como Cancelled (dispara TRG11 'Deleted' para seguidores) e limpa a watchlist.
            $auction->update([
                'status' => 'Cancelled',
                'id_stopped_by' => $adminId,
            ]);

            $auction->followers()->detach();
        });

        return redirect()
            ->route('admin.auctions.index')
            ->with('success', 'Auction "' . $title . '" has been removed from the platform.');
    }
}