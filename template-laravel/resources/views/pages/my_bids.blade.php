@extends('layouts.app')

@section('title', $user->name . ' | Bidding History')

@section('content')
<div class="px-4 sm:px-8 lg:px-32 py-14" data-id="{{ $user->id }}">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
        <h1 class="font-bold text-4xl sm:text-5xl">Bidding History</h1>
        <x-button :href="route('users.show', $user)" variant="secondary">Back to Profile</x-button>
    </div>

    @if ($bids->isEmpty())
        <div class="p-8 border-2 border-black">
            <p class="text-base">You have not placed any bids yet.</p>
        </div>
    @else
        <div class="border-2 border-black overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b-2 border-black bg-gray-100">
                        <th class="p-4 font-bold">Auction</th>
                        <th class="p-4 font-bold">Category</th>
                        <th class="p-4 font-bold">Your Bid</th>
                        <th class="p-4 font-bold">Current / Final Price</th>
                        <th class="p-4 font-bold">Date &amp; Time</th>
                        <th class="p-4 font-bold">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bids as $bid)
                        @php
                            $auction = $bid->auction;
                            $effectivePrice = $auction->effectivePrice();
                            $isWinningBid = $bid->amount >= $effectivePrice;
                        @endphp
                        <tr class="border-b border-gray-300 hover:bg-gray-50">
                            <td class="p-4 font-semibold">
                                <a href="{{ route('auctions.show', $auction) }}" class="underline hover:text-gray-600">
                                    {{ $auction->title }}
                                </a>
                            </td>
                            <td class="p-4 text-sm text-gray-600">
                                {{ $auction->category->name ?? '—' }}
                            </td>
                            <td class="p-4 font-bold">
                                {{ $bid->amount }} credits
                                @if ($bid->is_proxy && $bid->max_amount)
                                    <span class="block text-xs font-normal text-gray-500">
                                        Proxy max: {{ $bid->max_amount }} credits
                                    </span>
                                @endif
                            </td>
                            <td class="p-4">
                                {{ $effectivePrice }} credits
                            </td>
                            <td class="p-4 text-sm text-gray-600">
                                {{ $bid->timestamp->format('d/m/Y H:i') }}
                            </td>
                            <td class="p-4 text-sm font-semibold">
                                @if ($auction->status === 'Active')
                                    @if ($isWinningBid)
                                        <span class="inline-block whitespace-nowrap px-2 py-1 bg-green-100 text-green-800 border border-green-800">Highest Bid</span>
                                    @else
                                        <span class="px-2 py-1 bg-yellow-100 text-yellow-800 border border-yellow-800">Outbid</span>
                                    @endif
                                @elseif ($auction->status === 'Closed')
                                    @if ($auction->id_winner === $user->id && $isWinningBid)
                                        <span class="px-2 py-1 bg-green-200 text-green-900 border border-green-900">Won</span>
                                    @else
                                        <span class="inline-block whitespace-nowrap px-2 py-1 bg-gray-200 text-gray-800 border border-gray-600">Closed (Lost)</span>
                                    @endif
                                @else
                                    <span class="px-2 py-1 bg-red-100 text-red-800 border border-red-800">{{ $auction->status }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection