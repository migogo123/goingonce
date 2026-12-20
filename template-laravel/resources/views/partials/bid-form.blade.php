{{-- Bid form (US21 & US24): the part of the auction panel where a user places a manual or auto (proxy) bid. --}}

@php
    $user = Auth::guard('web')->user();

    $acceptsBids = $auction->status === 'Active'
        && $auction->end_date && $auction->end_date->isFuture();

    $minBid = $auction->minNextBid();
@endphp

<div class="bid-form mt-4">
    @if (! $user)
        <p class="text-gray-600"><a href="{{ route('login') }}" class="underline">Log in</a> to place a bid.</p>

    @elseif ($isOwner ?? false)
        <p class="text-gray-600">You can't bid on your own auction.</p>

    @elseif (! $acceptsBids)
        <p class="text-gray-600">This auction is not accepting bids.</p>

    @else
        <form id="bid-form"
        class="flex flex-col gap-3"
        data-url="{{ route('api.bid.store', $auction) }}"
        data-min-increment="{{ $auction->min_increment }}">
            @csrf

            <div class="flex flex-col gap-1">
                <div>
                    <label for="bid-amount" class="font-semibold">Your bid (credits)</label>
                    <x-help text="Your credits are held while you are the highest bidder. If someone bids more, they are given back to you." />
                </div>
                <input
                    id="bid-amount"
                    type="number"
                    name="amount"
                    min="{{ $minBid }}"
                    step="1"
                    value="{{ $minBid }}"
                    placeholder="e.g. {{ $minBid }}"
                    required
                    aria-describedby="bid-hint bid-message"
                    class="w-full border border-gray-300 rounded px-3 py-2"
                >
                <small id="bid-hint" class="text-sm text-gray-500">Minimum bid: {{ $minBid }} credits</small>
            </div>

            {{-- US24: Auto-Bidding (Proxy Bid) toggle & max limit --}}
            <div class="border border-gray-300 rounded p-3 bg-gray-50 flex flex-col gap-2">
                <label for="is-proxy" class="flex items-center gap-2 font-semibold text-sm cursor-pointer">
                    <input
                        id="is-proxy"
                        type="checkbox"
                        name="is_proxy"
                        value="1"
                        class="w-4 h-4"
                    >
                    Enable Auto-Bidding (Proxy Bid)
                </label>
                <x-help text="The site bids for you, step by step, only when someone outbids you, and never above your maximum limit." />

                <div id="proxy-max-container" class="hidden flex-col gap-1 pt-1">
                    <label for="bid-max-amount" class="text-sm font-semibold">Maximum auto-bid limit (credits)</label>
                    <input
                        id="bid-max-amount"
                        type="number"
                        name="max_amount"
                        min="{{ $minBid }}"
                        step="1"
                        placeholder="e.g. {{ $minBid + ($auction->min_increment * 5) }}"
                        aria-describedby="proxy-hint"
                        class="w-full border border-gray-300 rounded px-3 py-2 bg-white"
                    >
                    <small id="proxy-hint" class="text-xs text-gray-500">
                        The system will automatically outbid competitors by {{ $auction->min_increment }} credits up to this limit.
                    </small>
                </div>
            </div>

            <x-button type="submit">Place Bid</x-button>

            <p id="bid-message" class="text-sm" role="status" aria-live="polite"></p>
        </form>
    @endif
</div>

@push('scripts')
    <script src="{{ asset('js/bid.js') }}" defer></script>
@endpush