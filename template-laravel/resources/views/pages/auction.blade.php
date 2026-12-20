@extends('layouts.app')

@section('title', $auction->title . ' | ' . config('app.name', 'GoingOnce'))

@push('scripts')
    <script src="{{ asset('js/follow.js') }}" defer></script>
    <script src="{{ asset('js/question.js') }}" defer></script>
@endpush

@section('content')
<article class="auction-detail container">
    {{-- Cabeçalho do leilão: título, estado e categoria --}}
    <header class="auction-header">
        <div class="row">
            <div class="column column-75">
                @if ($auction->category)
                    <p class="auction-category">
                        @if ($auction->category->parent)
                            <a href="{{ route('categories.show', $auction->category->parent) }}">{{ $auction->category->parent->name }}</a> /
                        @endif
                        <strong><a href="{{ route('categories.show', $auction->category) }}">{{ $auction->category->name }}</a></strong>
                    </p>
                @endif

                <h2>{{ $auction->title }}</h2>
            </div>

            <div class="column column-25"  style="text-align: right;">
                @can('follow', $auction)
                    <form id="follow-form"
                        class="flex flex-col gap-2"
                        data-url="{{ route('api.auctions.follow', $auction) }}"
                        data-following="{{$isFollower ? 'true' : 'false'}}">
                            @csrf
                            <x-button type="submit">
                               {{$isFollower ? 'Unfollow' : 'Follow'}}
                            </x-button>
                            <p id="follow-message" class="text-sm" role="status" aria-live="polite"></p>
                    </form>
                @else {{-- se o leilao ja tiver fechado mas a pessoa segue--}}
                    @if($isFollower)
                        <form id="follow-form"
                            class="flex flex-col gap-2"
                            data-url="{{ route('api.auctions.unfollow', $auction) }}"
                            data-following='true'>
                                @csrf
                                <x-button type="submit">
                                Unfollow
                                </x-button>
                                <p id="follow-message" class="text-sm" role="status" aria-live="polite"></p>
                        </form>
                    @endif
                @endcan
                <span class="badge status-{{ strtolower($auction->status) }}">
                    {{ $auction->status }}
                </span>
            </div>
        </div>

        {{-- Ações exclusivas do dono do leilão --}}
        @can('update', $auction)
            <div class="owner-actions">
                @if (in_array($auction->status, ['Draft', 'Active'], true))
                    <a href="{{ route('auctions.edit', $auction) }}" class="button button-outline">
                        Edit Auction
                    </a>
                @endif

                @if (in_array($auction->status, ['Draft', 'Active'], true) && $auction->bids->isEmpty())
                    <form method="POST" action="{{ route('auctions.destroy', $auction) }}" style="display: inline;" onsubmit="return confirm('{{ $auction->status === 'Draft' ? 'Are you sure you want to delete this draft?' : 'Are you sure you want to cancel this auction?' }}');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="button button-clear">
                            {{ $auction->status === 'Draft' ? 'Delete Draft' : 'Cancel Auction' }}
                        </button>
                    </form>
                @endif
            </div>
        @endcan

        {{-- US54: Ações de moderação do Administrador diretamente na página do leilão --}}
        @if ($isAdmin && in_array($auction->status, ['Draft', 'Active', 'Stopped'], true))
            <section class="my-4 p-4 border-2 border-red-800 bg-red-50" aria-label="Administrator Moderation">
                <h3 class="font-bold text-base text-red-900 mb-2">Administrator Moderation</h3>
                <div class="flex flex-wrap gap-3">
                    @if ($auction->status === 'Active')
                        <form method="POST" action="{{ route('admin.auctions.stop', $auction) }}" onsubmit="return confirm('Stop this auction and refund any held credits?');">
                            @csrf
                            <button type="submit" class="button button-outline">Stop Auction</button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('admin.auctions.remove', $auction) }}" onsubmit="return confirm('Remove this auction for violating platform rules?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="button button-clear text-red-800">Remove Auction</button>
                    </form>
                </div>
            </section>
        @endif

        {{-- US39: Confirmação de receção do artigo pelo vencedor para libertar o escrow --}}
        @if ($auction->status === 'Closed' && Auth::guard('web')->check() && Auth::guard('web')->id() === $auction->id_winner && $auction->escrow)
            <section class="my-4 p-4 border-2 border-black bg-gray-50" aria-label="Escrow and Item Receipt">
                @if ($auction->escrow->status === 'Held')
                    <h3 class="font-bold text-lg">Confirm Item Receipt</h3>
                    <p class="text-sm my-2">
                        You won this auction for <strong>{{ number_format($auction->escrow->amount, 0, '.', ' ') }} credits</strong>, currently held in escrow.
                        Once you receive the item, confirm receipt below to release the credits to the seller.
                    </p>
                    <form method="POST" action="{{ route('auctions.confirmReceipt', $auction) }}" onsubmit="return confirm('Confirm that you have received the item and release the held credits to the seller?');">
                        @csrf
                        <x-button type="submit">Confirm Item Receipt</x-button>
                    </form>
                @elseif ($auction->escrow->status === 'Released')
                    <p class="text-sm font-semibold text-green-800">
                        Item receipt confirmed{{ $auction->escrow->receipt_date ? ' on ' . $auction->escrow->receipt_date->format('d/m/Y H:i') : '' }}.
                        {{ number_format($auction->escrow->amount, 0, '.', ' ') }} credits have been released to the seller.
                    </p>
                @endif            </section>
        @endif

    
        {{-- US38: the winner rates the seller (RatingPolicy decides who can) --}}
        @can('create', [App\Models\Rating::class, $auction])
            <section class="my-4 p-4 border-2 border-black bg-gray-50" aria-label="Rate the seller">
                <h3 class="font-bold text-lg">Rate the Seller</h3>
                <form method="POST" action="{{ route('ratings.store', $auction) }}" class="flex flex-col gap-2 max-w-md">
                    @csrf

                    <label for="rating-score">Score</label>
                    <select id="rating-score" name="score" required class="border border-black pl-1">
                        <option value="">Choose a score</option>
                        @for ($i = 5; $i >= 1; $i--)
                            <option value="{{ $i }}" @selected(old('score') == $i)>{{ $i }} / 5</option>
                        @endfor
                    </select>

                    <label for="rating-comment">Comment</label>
                    <textarea id="rating-comment" name="comment" rows="3" maxlength="1000" required
                        class="border border-black pl-1">{{ old('comment') }}</textarea>

                    {{-- the errors of this form are shown here --}}
                    @if ($errors->rating->any())
                        <span class="text-sm text-red-600" role="alert">{{ $errors->rating->first() }}</span>
                    @endif

                    <x-button type="submit">Send Rating</x-button>
                </form>
            </section>
        @endcan

        {{-- US38: when the sale is rated, everyone can see the rating --}}
        @if ($auction->rating)
            <p class="my-4 text-sm font-semibold">
                Seller rating for this sale: {{ $auction->rating->score }}/5 — "{{ $auction->rating->comment }}"
            </p>
        @endif


        {{-- US27: report the auction (ReportPolicy decides who can) --}}
        @can('reportAuction', [App\Models\Report::class, $auction])
            <details class="my-4" @if ($errors->report->any()) open @endif>
                <summary class="cursor-pointer underline">Report this auction</summary>

                <form method="POST" action="{{ route('reports.auction', $auction) }}" class="flex flex-col gap-2 max-w-md mt-2">
                    @csrf

                    <label for="report-reason">Reason</label>
                    <select id="report-reason" name="reason" required class="border border-black pl-1">
                        <option value="">Choose a reason</option>
                        @foreach (\App\Http\Controllers\ReportController::REASONS as $reason)
                            <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ $reason }}</option>
                        @endforeach
                    </select>

                    <label for="report-description">Description (optional)</label>
                    <textarea id="report-description" name="description" rows="3" maxlength="1000"
                        class="border border-black pl-1">{{ old('description') }}</textarea>

                    {{-- the errors of this form are shown here --}}
                    @if ($errors->report->any())
                        <span class="text-sm text-red-600" role="alert">{{ $errors->report->first() }}</span>
                    @endif

                    <x-button type="submit">Send Report</x-button>
                </form>
            </details>
        @endcan


    </header>

    <hr>

    {{-- Corpo principal: Imagens + Descrição à esquerda | Painel de licitação à direita --}}
    <div class="row">
        <div class="column column-60">
            {{-- Galeria de imagens --}}
            <section class="auction-gallery" aria-label="Auction images">
                @if ($auction->images->isNotEmpty())
                    @foreach ($auction->images as $image)
                        <figure>
                            <img src="{{ asset('storage/' . ltrim($image->path, '/')) }}" alt="{{ $auction->title }}">
                        </figure>
                    @endforeach
                @else
                    <p><em>No images provided for this auction.</em></p>
                @endif
            </section>

            {{-- Descrição e metadados --}}
            <section class="auction-description">
                <h3>Description</h3>
                <p>{{ $auction->description }}</p>

                <table>
                    <tbody>
                        <tr>
                            <th>Seller</th>
                            <td>
                                @if ($auction->owner)
                                    <a href="{{ route('users.show', $auction->owner) }}">
                                        {{ $auction->owner->name }}
                                    </a>
                                @else
                                    <span>Unknown</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Condition</th>
                            <td>{{ $auction->item_condition ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>Starting Price</th>
                            <td>{{ number_format($auction->starting_price, 0, '.', ' ') }} credits</td>
                        </tr>
                        <tr>
                            <th>Minimum Increment</th>
                            <td>{{ number_format($auction->min_increment, 0, '.', ' ') }} credits</td>
                        </tr>
                        <tr>
                            <th>Starts At</th>
                            <td>{{ $auction->start_date ? $auction->start_date->format('d/m/Y H:i') : '—' }}</td>
                        </tr>
                        <tr>
                            <th>Ends At</th>
                            <td>{{ ($auction->end_date ?? $auction->scheduled_end_date) ? ($auction->end_date ?? $auction->scheduled_end_date)->format('d/m/Y H:i') : '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>

        {{-- Coluna lateral: Painel de Licitação (US da Sara) --}}
        <aside class="column column-40">
            @include('partials.bid-panel', ['auction' => $auction, 'isOwner' => $isOwner])
        </aside>
    </div>

    <hr>

    {{-- Secção inferior: Histórico de Licitações (US da Sara) --}}
    <section class="auction-bids">
        @include('partials.bid-history', ['auction' => $auction])
    </section>

    <hr>

    @include('partials.questions', ['auction' => $auction])
</article>
@endsection