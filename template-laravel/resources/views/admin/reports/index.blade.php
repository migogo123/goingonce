@extends('layouts.app')

@section('title', 'Reports')

@section('inline_errors', true)

@section('content')
<section id="admin-reports">
    <p class="mb-4"><a href="{{ route('admin.dashboard') }}" class="underline">Back to dashboard</a></p>

    <h2 class="text-2xl font-semibold mb-6">Reports</h2>

    {{-- R1006: filter by status --}}
    <form method="GET" action="{{ route('admin.reports.index') }}" class="flex gap-2 items-center mb-6">
        <label for="report-status">Status</label>
        <select id="report-status" name="status" class="border border-black pl-1">
            <option value="">All</option>
            @foreach (['Pending', 'Resolved', 'Dismissed'] as $option)
                <option value="{{ $option }}" @selected($status === $option)>{{ $option }}</option>
            @endforeach
        </select>
        <button type="submit" class="underline">Filter</button>
    </form>

    {{-- the errors of the actions are shown here --}}
    @error('report')
        <p class="error text-red-600 mb-4" role="alert">{{ $message }}</p>
    @enderror
    @error('escrow')
        <p class="error text-red-600 mb-4" role="alert">{{ $message }}</p>
    @enderror

    @if ($reports->isEmpty())
        <p>There are no reports.</p>
    @else
        <ul class="space-y-4">
            @foreach ($reports as $report)
                {{-- a report is about an auction or about a user --}}
                @php
                    $auction = $report->auctions->first();
                    $reportedUser = $report->reportedUsers->first();
                @endphp

                <li class="border-2 border-black p-4">
                    <p class="font-semibold">{{ $report->reason }} · {{ $report->status }}</p>
                    <p class="text-sm text-gray-500">
                        {{ $report->date->format('d/m/Y H:i') }} · reported by {{ $report->reporter->name }}
                    </p>

                    @if ($auction)
                        <p>Auction: <a href="{{ route('auctions.show', $auction) }}" class="underline">{{ $auction->title }}</a></p>
                    @elseif ($reportedUser)
                        <p>User: <a href="{{ route('admin.user.show', $reportedUser) }}" class="underline">{{ $reportedUser->name }}</a></p>
                    @endif

                    @if ($report->description)
                        <p class="mt-1">"{{ $report->description }}"</p>
                    @endif

                    {{-- R1007: resolve or dismiss a pending report --}}
                    @if ($report->status === 'Pending')
                        @can('handle', $report)
                            <form method="POST" action="{{ route('admin.reports.update', $report) }}" class="flex gap-4 mt-2">
                                @csrf
                                @method('PATCH')
                                <button type="submit" name="status" value="Resolved" class="underline">Resolve</button>
                                <button type="submit" name="status" value="Dismissed" class="underline">Dismiss</button>
                            </form>
                        @endcan
                    @endif

                    {{-- R1008: the payment of this auction is in dispute --}}
                    @if ($auction && $auction->escrow && $auction->escrow->status === 'Disputed')
                        @can('resolve', $auction->escrow)
                            <div class="mt-3 p-3 border border-red-600">
                                <p class="font-semibold">
                                    Payment in dispute: {{ number_format($auction->escrow->amount, 0, '.', ' ') }} credits
                                </p>
                                <form method="POST" action="{{ route('admin.escrows.resolve', $auction->escrow) }}" class="flex gap-4 mt-2"
                                    onsubmit="return confirm('Are you sure? The credits will be moved and this cannot be undone.');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" name="status" value="Released" class="underline">Release to the seller</button>
                                    <button type="submit" name="status" value="Refunded" class="underline">Refund the winner</button>
                                </form>
                            </div>
                        @endcan
                    @endif
                </li>
            @endforeach
        </ul>

        <div class="mt-6">{{ $reports->links() }}</div>
    @endif
</section>
@endsection