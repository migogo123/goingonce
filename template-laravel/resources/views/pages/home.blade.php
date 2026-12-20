{{-- R201: home page. Shows the active auctions ending soon and the most recent ones. --}}

{{-- Use the common layout, so the page already has the header, the search bar, login/logout and the footer. --}}
@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8">

    {{-- Section: Ending soon. If there aren't any active auctions, show a message; otherwise, show the auctions. --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">Ending soon</h2>
        @if ($endingSoon->isEmpty())
            <p class="text-gray-500">There are no active auctions right now.</p>
        @else
            <ul class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6">
                @foreach ($endingSoon as $auction)
                    @include('partials.auction-card', ['auction' => $auction])
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Section: Recent auctions. Same as above, with the most recent auctions. --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">Recent auctions</h2>
        @if ($recent->isEmpty())
            <p class="text-gray-500">There are no active auctions right now.</p>
        @else
            <ul class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6">
                @foreach ($recent as $auction)
                    @include('partials.auction-card', ['auction' => $auction])
                @endforeach
            </ul>
        @endif
    </section>

</div>
@endsection

