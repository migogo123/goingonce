{{-- R602: Main Features (US09). Public page that explains how buying, selling, credits and escrow work. --}}

{{-- Use the common layout, so the page already has the header, the search bar, login/logout and the footer. --}}
@extends('layouts.app')

@section('title', 'Main Features · GoingOnce')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8">

    <h1 class="text-3xl font-bold mb-8">Main features</h1>

    {{-- Section: bidding --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">Bidding</h2>
        <ul class="list-disc pl-6 space-y-1">
            <li>The first bid must be at least the starting price.</li>
            <li>Every new bid must be higher than the current bid plus the minimum increment, chosen by the seller.</li>
            <li>You can't outbid yourself: wait until someone else bids.</li>
            <li>Bids are placed instantly, without reloading the page, and they are final.</li>
            <li>Anti-sniping:a bid in the last 15 minutes adds 30 minutes to the auction, so everyone has time to answer.</li>
        </ul>
    </section>

    {{-- Section: selling --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">Selling</h2>
        <ul class="list-disc pl-6 space-y-1">
            <li>Create an auction with a title, a description, at least one photo, a starting price and an end date.</li>
            <li>An auction lasts from 1 hour to 30 days.</li>
            <li>You can edit your auction only before the first bid.</li>
            <li>You can cancel your auction only if nobody has bid yet.</li>
        </ul>
    </section>

    {{-- Section: credits and escrow --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">Credits and escrow</h2>
        <ul class="list-disc pl-6 space-y-1">
            <li>You bid with credits that you add to your account.</li>
            <li>When you bid, the amount is held. If someone outbids you, your credits come back to you.</li>
            <li>When the auction ends, the winner's credits are kept safe by GoingOnce (escrow).</li>
            <li>The seller gets the credits when the winner confirms that the item arrived, or after 14 days.</li>
        </ul>
    </section>

    {{-- Section: safety --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">Safety and trust</h2>
        <ul class="list-disc pl-6 space-y-1">
            <li>After a sale, the winner can rate the seller. Ratings are shown on the seller's profile.</li>
            <li>You can report a user or an auction that breaks the rules.</li>
            <li>Administrators review reports and can block users. Blocked users can't bid or sell.</li>
        </ul>
    </section>

    {{-- Section: other features. Search and notifications. --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">Search and notifications</h2>
        <ul class="list-disc pl-6 space-y-1">
            <li>Search auctions by keywords, and filter them by category, price and condition.</li>
            <li>Get a notification when someone outbids you, when you win, or when your auction gets a new bid.</li>
        </ul>
    </section>

</div>
@endsection