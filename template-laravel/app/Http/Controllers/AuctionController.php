<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\Category;
use Carbon\Carbon;
use App\Support\TriggerError;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AuctionController extends Controller
{
    public function show(Auction $auction)
    {
        $isOwner = Auth::guard('web')->check() && Auth::guard('web')->id() === $auction->id_owner;
        $isAdmin = Auth::guard('admin')->check();
        $isFollower = $auction->followers()->where('id_users',Auth::guard('web')->id())->exists();

        if (!$isAdmin) {
            Gate::authorize('view', $auction);
        }

        $auction->load(['owner', 'category.parent', 'images', 'bids.bidder', 'winner', 'questions.asker']);

        return view('pages.auction', [
            'auction' => $auction,
            'isFollower' => $isFollower,
            'isOwner' => $isOwner,
            'isAdmin' => $isAdmin,
            'effectivePrice' => $auction->effectivePrice(),
            'minNextBid' => $auction->minNextBid(),
        ]);
    }

    /**
     * R203: Mostrar formulário de criação de leilão.
     */
    public function create()
    {
        Gate::authorize('create', Auction::class);

        $categories = Category::with('parent')
            ->whereNotNull('id_parent')
            ->orderBy('id_parent')
            ->orderBy('name')
            ->get();

        return view('pages.create-auction', [
            'categories' => $categories,
        ]);
    }

    /**
     * R204: Validar e guardar um novo leilão na base de dados.
     */
    public function store(Request $request)
    {
        Gate::authorize('create', Auction::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'id_category' => ['required', 'integer', 'exists:category,id'],
            'item_condition' => ['required', 'in:New,Used'],
            'starting_price' => ['required', 'integer', 'min:1'],
            'min_increment' => ['required', 'integer', 'min:1'],
            'start_date' => ['nullable', 'date', 'after_or_equal:' . Carbon::now()->subMinute()->format('Y-m-d H:i:s')],
            'scheduled_end_date' => ['required', 'date'],
            'status' => ['required', 'in:Active,Draft'],
            'images' => ['required_if:status,Active', 'nullable', 'array', 'min:1', 'max:5'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
        ], [
            'images.required_if' => 'You must upload at least 1 image to publish an auction (or save it as a Draft first).',
        ]);

        // Se o utilizador não preencher start_date, começa imediatamente (now()).
        $startDate = !empty($validated['start_date'])
            ? Carbon::parse($validated['start_date'])
            : Carbon::now();

        $scheduledEndDate = Carbon::parse($validated['scheduled_end_date']);

        // Validar restrição da BD: duração entre 1 hora e 30 dias após start_date.
        if ($scheduledEndDate->lt($startDate->copy()->addHour())) {
            return back()
                ->withInput()
                ->withErrors(['scheduled_end_date' => 'The end date must be at least 1 hour after the start date.']);
        }

        if ($scheduledEndDate->gt($startDate->copy()->addDays(30))) {
            return back()
                ->withInput()
                ->withErrors(['scheduled_end_date' => 'The end date cannot be more than 30 days after the start date.']);
        }

        $storedPaths = [];

        try {
            $auction = DB::transaction(function () use ($request, $validated, $startDate, $scheduledEndDate, &$storedPaths) {
                // 1. Inserir primeiro como 'Draft' para satisfazer o trigger validate_auction() antes das imagens existirem.
                $auction = Auction::create([
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'starting_price' => $validated['starting_price'],
                    'current_price' => null,
                    'min_increment' => $validated['min_increment'],
                    'item_condition' => $validated['item_condition'],
                    'status' => 'Draft',
                    'start_date' => $startDate,
                    'scheduled_end_date' => $scheduledEndDate,
                    'end_date' => $scheduledEndDate,
                    'id_owner' => Auth::guard('web')->id(),
                    'id_category' => $validated['id_category'],
                ]);

                // 2. Guardar ficheiros e registar as imagens associadas na tabela auction_image.
                if ($request->hasFile('images')) {
                    foreach ($request->file('images') as $imageFile) {
                        $path = $imageFile->store('auctions', 'public');
                        $storedPaths[] = $path;

                        AuctionImage::create([
                            'path' => $path,
                            'id_auction' => $auction->id,
                        ]);
                    }
                }

                // 3. Se o utilizador clicou em "Publish Auction", ativar agora que já existem imagens na BD.
                if ($validated['status'] === 'Active') {
                    $auction->update(['status' => 'Active']);
                }

                return $auction;
            });
        } catch (Throwable $e) {
            if (!empty($storedPaths)) {
                Storage::disk('public')->delete($storedPaths);
            }

            if ($this->refusedByTrigger($e)) {
                return back()->withInput()->withErrors([$this->triggerField($e) => TriggerError::message($e)]);
            }

            throw $e;
        }

        return redirect()
            ->route('auctions.show', $auction)
            ->with('success', $auction->status === 'Draft'
                ? 'Auction saved as draft.'
                : 'Auction created and published successfully!');
    }

    /**
     * R205: Mostrar formulário de edição de um leilão existente.
     */
    public function edit(Auction $auction)
    {
        Gate::authorize('update', $auction);

        if (!in_array($auction->status, ['Draft', 'Active'], true)) {
            return redirect()
                ->route('auctions.show', $auction)
                ->withErrors(['status' => 'Closed, cancelled, or stopped auctions cannot be edited.']);
        }

        $auction->load('images');

        $categories = Category::with('parent')
            ->whereNotNull('id_parent')
            ->orderBy('id_parent')
            ->orderBy('name')
            ->get();

        $hasBids = $auction->bids()->exists();

        return view('pages.edit-auction', [
            'auction' => $auction,
            'categories' => $categories,
            'hasBids' => $hasBids,
        ]);
    }

    /**
     * R206: Validar e guardar alterações a um leilão existente.
     */
    public function update(Request $request, Auction $auction)
    {
        Gate::authorize('update', $auction);

        if (!in_array($auction->status, ['Draft', 'Active'], true)) {
            return redirect()
                ->route('auctions.show', $auction)
                ->withErrors(['status' => 'Closed, cancelled, or stopped auctions cannot be edited.']);
        }

        $hasBids = $auction->bids()->exists();

        // Se já houver licitações, o leilão só pode manter-se Active (não pode voltar a Draft).
        $allowedStatuses = $hasBids ? 'in:Active' : 'in:Active,Draft';

        $validated = $request->validate([
            'title' => [$hasBids ? 'nullable' : 'required', 'string', 'max:200'],
            'description' => [$hasBids ? 'nullable' : 'required', 'string', 'max:5000'],
            'id_category' => ['required', 'integer', 'exists:category,id'],
            'item_condition' => ['required', 'in:New,Used'],
            'starting_price' => [$hasBids ? 'nullable' : 'required', 'integer', 'min:1'],
            'min_increment' => [$hasBids ? 'nullable' : 'required', 'integer', 'min:1'],
            'start_date' => ['nullable', 'date'],
            'scheduled_end_date' => [$hasBids ? 'nullable' : 'required', 'date'],
            'status' => ['required', $allowedStatuses],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
        ]);

        // Datas de início e fim só podem ser alteradas se não houver licitações.
        $startDate = (!$hasBids && $auction->status === 'Draft' && !empty($validated['start_date']))
            ? Carbon::parse($validated['start_date'])
            : $auction->start_date;

        $scheduledEndDate = (!$hasBids && !empty($validated['scheduled_end_date']))
            ? Carbon::parse($validated['scheduled_end_date'])
            : $auction->scheduled_end_date;

        if (!$hasBids) {
            if ($scheduledEndDate->lt($startDate->copy()->addHour())) {
                return back()
                    ->withInput()
                    ->withErrors(['scheduled_end_date' => 'The end date must be at least 1 hour after the start date.']);
            }

            if ($scheduledEndDate->gt($startDate->copy()->addDays(30))) {
                return back()
                    ->withInput()
                    ->withErrors(['scheduled_end_date' => 'The end date cannot be more than 30 days after the start date.']);
            }
        }

        // Calcular quantas imagens vão sobrar após remoções + novos uploads.
        $existingIds = $auction->images()->pluck('id')->all();
        $idsToRemove = array_intersect($existingIds, $validated['remove_images'] ?? []);
        $remainingCount = count($existingIds) - count($idsToRemove);
        $newUploadsCount = $request->hasFile('images') ? count($request->file('images')) : 0;
        $finalImageCount = $remainingCount + $newUploadsCount;

        if ($finalImageCount > 5) {
            return back()
                ->withInput()
                ->withErrors(['images' => 'An auction can have at most 5 images in total.']);
        }

        if ($validated['status'] === 'Active' && $finalImageCount < 1) {
            return back()
                ->withInput()
                ->withErrors(['images' => 'An active auction must have at least 1 image.']);
        }

        $filesToDeleteFromDisk = [];
        $newStoredPaths = [];

        try {
            DB::transaction(function () use (
                $request,
                $auction,
                $validated,
                $hasBids,
                $startDate,
                $scheduledEndDate,
                $idsToRemove,
                &$filesToDeleteFromDisk,
                &$newStoredPaths
            ) {
                // 1. Apagar registos de imagens marcadas para remoção (antes de ativar, caso passe de Draft para Active).
                if (!empty($idsToRemove)) {
                    $imagesToDelete = AuctionImage::where('id_auction', $auction->id)
                        ->whereIn('id', $idsToRemove)
                        ->get();

                    foreach ($imagesToDelete as $img) {
                        $filesToDeleteFromDisk[] = $img->path;
                        $img->delete();
                    }
                }

                // 2. Guardar novas imagens enviadas.
                if ($request->hasFile('images')) {
                    foreach ($request->file('images') as $imageFile) {
                        $path = $imageFile->store('auctions', 'public');
                        $newStoredPaths[] = $path;

                        AuctionImage::create([
                            'path' => $path,
                            'id_auction' => $auction->id,
                        ]);
                    }
                }

                // 3. Preparar dados a atualizar respeitando BR07 e preservando anti-sniping quando há bids.
                $updateData = [
                    'id_category' => $validated['id_category'],
                    'item_condition' => $validated['item_condition'],
                    'status' => $validated['status'],
                ];

                if (!$hasBids) {
                    $updateData['title'] = $validated['title'];
                    $updateData['description'] = $validated['description'];
                    $updateData['starting_price'] = $validated['starting_price'];
                    $updateData['min_increment'] = $validated['min_increment'];
                    $updateData['start_date'] = $startDate;
                    $updateData['scheduled_end_date'] = $scheduledEndDate;
                    $updateData['end_date'] = $scheduledEndDate;
                    $updateData['last_edit_date'] = Carbon::now()->gte($startDate)
                        ? Carbon::now()
                        : null;
                }

                $auction->update($updateData);
            });
        } catch (Throwable $e) {
            if (!empty($newStoredPaths)) {
                Storage::disk('public')->delete($newStoredPaths);
            }

            if ($this->refusedByTrigger($e)) {
                return back()->withInput()->withErrors([$this->triggerField($e) => TriggerError::message($e)]);
            }

            throw $e;
        }

        // Limpar ficheiros antigos do disco apenas após o commit bem-sucedido da transação.
        foreach ($filesToDeleteFromDisk as $filePath) {
            if (!str_starts_with($filePath, 'http')) {
                Storage::disk('public')->delete($filePath);
            }
        }

        return redirect()
            ->route('auctions.show', $auction)
            ->with('success', 'Auction updated successfully!');
    }

    /**
     * R207: Cancelar um leilão ativo (status = 'Cancelled') ou eliminar um rascunho ('Draft').
     */
    public function destroy(Auction $auction)
    {
        Gate::authorize('delete', $auction);

        if (!in_array($auction->status, ['Draft', 'Active'], true)) {
            return redirect()
                ->route('auctions.show', $auction)
                ->withErrors(['status' => 'Only draft or active auctions can be cancelled or deleted.']);
        }

        // Regra BR06: O dono não pode cancelar um leilão que já tenha licitações.
        if ($auction->bids()->exists()) {
            return redirect()
                ->route('auctions.show', $auction)
                ->withErrors(['status' => 'You cannot cancel an auction that already has bids.']);
        }

        $ownerId = $auction->id_owner;

        // Se for apenas um rascunho (Draft), removemos fisicamente o registo e os ficheiros das imagens.
        if ($auction->status === 'Draft') {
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
                ->route('users.auctions', $ownerId)
                ->with('success', 'Draft auction deleted successfully.');
        }

        // Cancelling notifies the followers (TRG11) and removes the auction from their watchlist.
        // If a bid arrives before the update, the trigger refuses it (BR06) and we show the message
        try {
            DB::transaction(function () use ($auction) {
                $auction->update(['status' => 'Cancelled']);
                $auction->followers()->detach();
            });
        } catch (QueryException $e) {
            if (!$this->refusedByTrigger($e)) {
                throw $e;
            }

            return redirect()
                ->route('auctions.show', $auction)
                ->withErrors(['status' => TriggerError::message($e)]);
        }

        return redirect()
            ->route('users.auctions', $ownerId)
            ->with('success', 'Auction cancelled successfully.');
    }

    // US11: os triggers recusam com RAISE EXCEPTION; a mensagem volta para o formulário em vez de dar erro 500
    private function refusedByTrigger(Throwable $e): bool
    {
        return $e instanceof QueryException && TriggerError::is($e);
    }

    // As mensagens das imagens aparecem junto ao campo das imagens; as outras no topo do formulário
    private function triggerField(QueryException $e): string
    {
        return str_contains(TriggerError::message($e), 'image') ? 'images' : 'status';
    }
}
