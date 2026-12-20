<div class="bid-panel" style="padding: 1.5rem; border: 1px solid #d1d1d1; border-radius: 4px;">
    <h3>Current Price</h3>
    <p style="font-size: 2.4rem; font-weight: bold; margin-bottom: 0.5rem;">
        {{ number_format($auction->effectivePrice(), 0, '.', ' ') }} credits
    </p>
    <p style="font-size: 1.3rem; color: #606c76;">
        {{ $auction->bids->count() }} {{ $auction->bids->count() === 1 ? 'bid' : 'bids' }} placed
    </p>

    <hr>

    @if ($auction->status === 'Active')
        <p>
            <strong>Minimum next bid:</strong>
            {{ number_format($auction->minNextBid(), 0, '.', ' ') }} credits
        </p>

        @auth('web')
            @if ($isOwner)
                <p><em>You are the seller of this auction and cannot place bids on it.</em></p>
            @elsecan('create', [App\Models\Bid::class, $auction])
                {{-- Bid form (input + "Place Bid" button) goes here --}}
                @include('partials.bid-form', ['auction' => $auction, 'isOwner' => $isOwner])
            @else
                <p><em>Your account is blocked and cannot place bids.</em></p>
            @endif
        @else
            <p>
                <a href="{{ route('login') }}">Log in</a> to place a bid on this auction.
            </p>
        @endauth

    @elseif ($auction->status === 'Closed')
        <p><strong>This auction has ended.</strong></p>
        @if ($auction->winner)
            <p>
                Winner:
                <a href="{{ route('users.show', $auction->winner) }}">
                    {{ $auction->winner->name }}
                </a>
            </p>
        @else
            <p><em>Closed with no winning bids.</em></p>
        @endif

    @elseif ($auction->status === 'Draft')
        <p><em>This auction is still a draft and is not open for bidding.</em></p>

    @elseif ($auction->status === 'Stopped')
        <p><em>This auction was stopped by an administrator.</em></p>

    @else
        <p><em>This auction has been cancelled.</em></p>
    @endif
</div>
