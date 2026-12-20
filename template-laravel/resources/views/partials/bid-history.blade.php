<h3>Bid History ({{ $auction->bids->count() }})</h3>

@if ($auction->bids->isEmpty())
    <p><em>No bids have been placed yet. Be the first to bid!</em></p>
@else
    <table>
        <thead>
            <tr>
                <th>Bidder</th>
                <th>Amount</th>
                <th>Type</th>
                <th>Date &amp; Time</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($auction->bids as $bid)
                <tr>
                    <td>
                        @if ($bid->bidder)
                            <a href="{{ route('users.show', $bid->bidder) }}">
                                {{ $bid->bidder->name }}
                            </a>
                        @else
                            <span>Anonymous</span>
                        @endif
                    </td>
                    <td><strong>{{ number_format($bid->amount, 0, '.', ' ') }} credits</strong></td>
                    <td>{{ $bid->is_proxy ? 'Auto (Proxy)' : 'Manual' }}</td>
                    <td>{{ $bid->timestamp ? $bid->timestamp->format('d/m/Y H:i:s') : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
