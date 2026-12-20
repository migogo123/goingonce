{{-- R603: FAQ (US09). Public page with answers to frequently asked questions. --}}

{{-- Use the common layout, so the page already has the header, the search bar, login/logout and the footer. --}}
@extends('layouts.app')

@section('title', 'FAQ · GoingOnce')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8">

    <h1 class="text-3xl font-bold mb-8">Frequently asked questions</h1>

    {{-- Each question uses <details> and <summary>: click the question to open the answer.
         It works without JavaScript and with the keyboard. --}}

    {{-- Section: account. --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">Account</h2>

        <details class="border-b border-gray-200 py-3">
            <summary class="font-semibold cursor-pointer">Do I need an account?</summary>
            <p class="mt-2">You can browse and search auctions without an account. To bid or to sell, you need to sign up.</p>
        </details>

        <details class="border-b border-gray-200 py-3">
            <summary class="font-semibold cursor-pointer">I forgot my password. What can I do?</summary>
            <p class="mt-2">On the login page, click "Forgot your password?". We will send you an email with a link to choose a new one.</p>
        </details>

        <details class="border-b border-gray-200 py-3">
            <summary class="font-semibold cursor-pointer">Can I delete my account?</summary>
            <p class="mt-2">Yes, from your profile. You can't delete it while you have active auctions, the highest bid on an active auction, or a sale that is not finished. Your old bids and reviews stay, but they show "Deleted User".</p>
        </details>
    </section>

    {{-- Section: bidding and credits. --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">Bidding and credits</h2>

        <details class="border-b border-gray-200 py-3">
            <summary class="font-semibold cursor-pointer">How do I bid?</summary>
            <p class="mt-2">Open an auction, write your amount and click "Place Bid". The box already shows the minimum bid you can make.</p>
        </details>

        <details class="border-b border-gray-200 py-3">
            <summary class="font-semibold cursor-pointer">Why was my bid refused?</summary>
            <p class="mt-2">Your bid may be too low, you may not have enough credits, you may already have the highest bid, or the auction may be over. The message under the button tells you why.</p>
        </details>

        <details class="border-b border-gray-200 py-3">
            <summary class="font-semibold cursor-pointer">What happens to my credits when I bid?</summary>
            <p class="mt-2">They are held, so you can't use them twice. If someone outbids you, they come back to your account.</p>
        </details>

        <details class="border-b border-gray-200 py-3">
            <summary class="font-semibold cursor-pointer">Why did the end time of an auction change?</summary>
            <p class="mt-2">A bid in the last 15 minutes adds 30 minutes to the auction, so everyone has time to answer.</p>
        </details>
    </section>

    {{-- Section: selling. --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">Selling</h2>

        <details class="border-b border-gray-200 py-3">
            <summary class="font-semibold cursor-pointer">Can I change my auction after I publish it?</summary>
            <p class="mt-2">Yes, but only before the first bid. After that, the details are locked, to be fair with the bidders.</p>
        </details>

        <details class="border-b border-gray-200 py-3">
            <summary class="font-semibold cursor-pointer">When do I get the credits of a sale?</summary>
            <p class="mt-2">When the winner confirms that the item arrived. If the winner doesn't answer, you get them after 14 days.</p>
        </details>
    </section>

    {{-- Section: safety. --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">Safety</h2>

        <details class="border-b border-gray-200 py-3">
            <summary class="font-semibold cursor-pointer">How do I report a user or an auction?</summary>
            <p class="mt-2">Use the "Report" button on the auction page or on the user's profile. An administrator will review it.</p>
        </details>

        <details class="border-b border-gray-200 py-3">
            <summary class="font-semibold cursor-pointer">The item didn't arrive. What can I do?</summary>
            <p class="mt-2">Report the auction before confirming that you received it. An administrator will check and can give you your credits back.</p>
        </details>
    </section>

    {{-- Link to the contacts page, for questions that are not here. --}}
    <p>
        Didn't find your answer? <a href="{{ route('contacts') }}" class="underline">Contact us</a>.
    </p>

</div>
@endsection