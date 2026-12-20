@extends('layouts.app')

@section('title', 'Manage Auctions — Admin')

@section('content')
<section id="admin-auctions">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h2 class="text-2xl font-semibold">Manage Auctions</h2>

        @if ($expiredActiveCount > 0)
            <form method="POST" action="{{ route('admin.auctions.closeExpired') }}">
                @csrf
                <button type="submit">
                    Close Expired Auctions ({{ $expiredActiveCount }})
                </button>
            </form>
        @endif
    </div>

    <form method="GET" action="{{ route('admin.auctions.index') }}" class="flex flex-wrap items-end gap-4 mb-6">
        <div>
            <label for="search" class="block text-sm font-medium mb-1">Search</label>
            <input id="search" type="text" name="search" value="{{ $search }}" placeholder="Title or description">
        </div>

        <div>
            <label for="status" class="block text-sm font-medium mb-1">Status</label>
            <select id="status" name="status">
                <option value="">All statuses</option>
                @foreach (['Draft', 'Active', 'Stopped', 'Closed', 'Cancelled'] as $st)
                    <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit">Filter</button>
        <a href="{{ route('admin.auctions.index') }}" class="underline ml-2">Reset</a>
    </form>

    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="border-b">
                <th class="py-2 pr-4">ID</th>
                <th class="py-2 pr-4">Title</th>
                <th class="py-2 pr-4">Seller</th>
                <th class="py-2 pr-4">Current Price</th>
                <th class="py-2 pr-4">Bids</th>
                <th class="py-2 pr-4">Ends At</th>
                <th class="py-2 pr-4">Status</th>
                <th class="py-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($auctions as $auction)
                <tr class="border-b">
                    <td class="py-2 pr-4">{{ $auction->id }}</td>
                    <td class="py-2 pr-4">
                        <a href="{{ route('auctions.show', $auction) }}" class="underline">{{ $auction->title }}</a>
                    </td>
                    <td class="py-2 pr-4">{{ $auction->owner?->name ?? '—' }}</td>
                    <td class="py-2 pr-4">{{ number_format($auction->effectivePrice(), 0, '.', ' ') }} credits</td>
                    <td class="py-2 pr-4">{{ $auction->bids_count }}</td>
                    <td class="py-2 pr-4">{{ $auction->end_date ? $auction->end_date->format('d/m/Y H:i') : '—' }}</td>
                    <td class="py-2 pr-4 font-semibold">
                        {{ $auction->status }}
                        @if ($auction->stoppedBy)
                            <span class="block text-xs font-normal text-gray-500">by {{ $auction->stoppedBy->name }}</span>
                        @endif
                    </td>
                    <td class="py-2">
                        <div class="flex flex-wrap gap-3">
                            @if ($auction->status === 'Active' && $auction->end_date && $auction->end_date->isPast())
                                <form method="POST" action="{{ route('admin.auctions.updateStatus', $auction) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="Closed">
                                    <button type="submit" class="underline">Close Expired</button>
                                </form>
                            @endif

                            @if ($auction->status === 'Stopped' && $auction->end_date && $auction->end_date->isFuture())
                                <form method="POST" action="{{ route('admin.auctions.updateStatus', $auction) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="Active">
                                    <button type="submit" class="underline">Reactivate</button>
                                </form>
                            @endif

                            @if ($auction->status === 'Active')
                                <form method="POST" action="{{ route('admin.auctions.stop', $auction) }}" class="inline" onsubmit="return confirm('Stop this auction and refund any held credits?');">
                                    @csrf
                                    <button type="submit" class="underline text-amber-800">Stop</button>
                                </form>
                            @endif

                            @if (in_array($auction->status, ['Draft', 'Active', 'Stopped'], true))
                                <form method="POST" action="{{ route('admin.auctions.remove', $auction) }}" class="inline" onsubmit="return confirm('Remove this auction for violating platform rules?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="underline text-red-700">Remove</button>
                                </form>
                            @endif

                            @if (in_array($auction->status, ['Closed', 'Cancelled'], true))
                                <span class="text-sm text-gray-500">No actions available</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="py-4 text-gray-600">No auctions found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="mt-6">
        {{ $auctions->links() }}
    </div>
</section>
@endsection