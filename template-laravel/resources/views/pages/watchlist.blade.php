@extends('layouts.app')

@section('title', 'Watchlist | GoingOnce')

@section('content')
<div class="px-4 sm:px-8 lg:px-32 py-14">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="font-bold text-4xl sm:text-5xl">Followed Auctions</h1>
            <p class="text-gray-600 mt-2">Track the current status and prices of the auctions in your watchlist.</p>
        </div>
        <x-button :href="route('search')" variant="secondary">Browse Auctions</x-button>
    </div>

    @if ($auctions->isEmpty())
        <div class="p-8 border-2 border-black">
            <p class="text-base">You are not following any auctions yet.</p>
        </div>
    @else
        <ul id="watchlist-grid" class="p-4 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 border-2 border-black">
            @foreach ($auctions as $auction)
                @php
                    $image = $auction->images->first()?->path;
                    $bids = $auction->bids_count ?? 0;
                    $statusClasses = match ($auction->status) {
                        'Active' => 'bg-green-100 text-green-800 border-green-800',
                        'Closed' => 'bg-gray-200 text-gray-800 border-gray-700',
                        'Stopped', 'Cancelled' => 'bg-red-100 text-red-800 border-red-800',
                        default => 'bg-yellow-100 text-yellow-800 border-yellow-800',
                    };
                @endphp
                <li class="border border-gray-300 rounded p-4 flex flex-col justify-between watchlist-item">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="px-2 py-0.5 text-xs font-bold border {{ $statusClasses }}">
                                {{ $auction->status }}
                            </span>
                            @if ($auction->end_date)
                                <time class="text-xs text-gray-500" datetime="{{ $auction->end_date->toIso8601String() }}">
                                    {{ $auction->endsLabel() }}
                                </time>
                            @endif
                        </div>

                        <a href="{{ route('auctions.show', $auction) }}">
                            @if ($image)
                                <img class="w-full aspect-[4/3] object-cover bg-gray-100" src="{{ asset('storage/' . $image) }}" alt="{{ $auction->title }}" loading="lazy">
                            @endif
                            <h2 class="text-lg font-semibold my-2 hover:underline">{{ $auction->title }}</h2>
                        </a>

                        <p class="text-sm mb-3">
                            <strong>{{ $auction->displayPrice() }} credits</strong> · {{ trans_choice('{1} :count bid|[0,*] :count bids', $bids) }} · {{ $auction->category?->name }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-gray-200">
                        <a href="{{ route('auctions.show', $auction) }}" class="text-sm font-semibold underline hover:text-gray-600">
                            View Auction
                        </a>
                        <button
                            type="button"
                            class="unfollow-btn text-sm text-red-700 hover:underline font-semibold"
                            data-url="{{ route('api.auctions.unfollow', $auction) }}"
                        >
                            Unfollow
                        </button>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    const grid = document.getElementById('watchlist-grid');

    document.querySelectorAll('.unfollow-btn').forEach(function (button) {
        button.addEventListener('click', async function () {
            button.disabled = true;

            try {
                const response = await fetch(button.dataset.url, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                });

                if (response.ok) {
                    const card = button.closest('.watchlist-item');
                    if (card) card.remove();

                    if (grid && grid.children.length === 0) {
                        grid.outerHTML = '<div class="p-8 border-2 border-black"><p class="text-base">You are not following any auctions yet.</p></div>';
                    }
                } else {
                    button.disabled = false;
                }
            } catch (e) {
                button.disabled = false;
            }
        });
    });
});
</script>
@endpush