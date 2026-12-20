{{-- R605: Terms of Service (US09). Public page with the rules that every user accepts when using GoingOnce. --}}

{{-- Use the common layout, so the page already has the header, the search bar, login/logout and the footer. --}}
@extends('layouts.app')

@section('title', 'Terms of Service · GoingOnce')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8">

    <h1 class="text-3xl font-bold mb-2">Terms of Service</h1>
    <p class="text-gray-500 mb-8">Last updated: December 2026</p>

    <p class="mb-12">
        By using GoingOnce, you accept these terms.
    </p>

    {{-- Section 1: accounts. --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">1. Your account</h2>
        <ul class="list-disc pl-6 space-y-1">
            <li>You must give a valid email and keep your password secret.</li>
            <li>You are responsible for everything done with your account.</li>
            <li>Administrator accounts are only for managing the platform: they can't buy, sell or rate.</li>
        </ul>
    </section>

    {{-- Section 2: auctions and bids (BR02, BR03, BR04, BR06, BR07, BR08, BR13). --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">2. Auctions and bids</h2>
        <ul class="list-disc pl-6 space-y-1">
            <li>A bid is a promise to buy. Bids are final and can't be changed or cancelled.</li>
            <li>You can't bid on your own auctions.</li>
            <li>Sellers can edit an auction only before the first bid, and cancel it only if there are no bids.</li>
            <li>An auction lasts from 1 hour to 30 days. A bid in the last 15 minutes adds 30 minutes.</li>
            <li>When the auction ends, the highest bid wins. If there are no bids, there is no winner.</li>
        </ul>
    </section>

    {{-- Section 3: credits and escrow (BR05, BR14). --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">3. Credits and payment</h2>
        <ul class="list-disc pl-6 space-y-1">
            <li>You need enough credits for every bid. The amount of your highest bid is held until you are outbid or the auction ends.</li>
            <li>The winner's credits are held by GoingOnce (escrow) until the winner confirms that the item arrived.</li>
            <li>If the winner doesn't confirm or report a problem within 14 days, the credits go to the seller.</li>
            <li>Sellers and winners arrange the delivery of the item between them.</li>
        </ul>
    </section>

    {{-- Section 4: behaviour and moderation (BR10, BR12). --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">4. Behaviour and moderation</h2>
        <ul class="list-disc pl-6 space-y-1">
            <li>Don't sell illegal or dangerous items, and don't post false or offensive content.</li>
            <li>Only the winner of an auction can rate the seller, once, after the auction is closed.</li>
            <li>Anyone can report a user or an auction. Administrators review every report.</li>
            <li>Administrators can stop auctions and block users who break these terms. Blocked users can log in, but can't bid, sell or write reviews.</li>
        </ul>
    </section>

    {{-- Section 5: deleting the account (BR09). --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">5. Deleting your account</h2>
        <ul class="list-disc pl-6 space-y-1">
            <li>You can delete your account, except while you have active auctions, the highest bid on an active auction, or a sale still in escrow.</li>
            <li>When you delete it, your personal data is removed. Your old bids, auctions and reviews stay, shown as "Deleted User".</li>
        </ul>
    </section>

    {{-- Contact link, for questions about the terms. --}}
    <p>
        Questions about these terms? <a href="{{ route('contacts') }}" class="underline">Contact us</a>.
    </p>

</div>
@endsection