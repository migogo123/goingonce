{{-- R601: About Us (US09). Public page that explains what GoingOnce is and its general rules. --}}

{{-- Use the common layout--}}
@extends('layouts.app')

@section('title', 'About Us · GoingOnce')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8">

    <h1 class="text-3xl font-bold mb-8">About GoingOnce</h1>

    {{-- Section: why GoingOnce exists (Project vision, A1). --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">Why GoingOnce</h2>
        <p class="mb-2">
            Traditional auctions can feel complex and exclusive: you often need special knowledge,
            contacts or a lot of paperwork to take part. Many people miss great items and good sales because of this.
        </p>
        <p>
            GoingOnce is an online auction platform that makes auctions simple, fast and open to everyone.
            With one account you can buy and sell, bid in real time, and trust that the rules are fair for all.
        </p>
    </section>

    {{-- Section: our goals (Project goals, A1). --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">Our goals</h2>
        <ul class="list-disc pl-6 space-y-2">
            <li><strong>Auctions for everyone:</strong> anyone can take part, without training or special knowledge.</li>
            <li><strong>Buy and sell with one account:</strong> switch between buying and selling at any time.</li>
            <li><strong>Fair bidding:</strong> a late bid makes the auction longer, so nobody wins in the last second unfairly.</li>
            <li><strong>Trust:</strong> ratings, reports and moderation keep the community safe.</li>
            <li><strong>Always up to date:</strong> notifications tell you when something happens in your auctions.</li>
        </ul>
    </section>

    {{-- Section: general rules. The main rules of the platform. --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">General rules</h2>
        <ul class="list-disc pl-6 space-y-1">
            <li>You need an account to bid or to sell. Visitors can browse and search auctions.</li>
            <li>You bid with credits that you add to your account.</li>
            <li>Bids are final: you can't change or cancel a bid.</li>
            <li>You can't bid on your own auctions.</li>
            <li>The seller gets the credits only after the winner receives the item.</li>
        </ul>
    </section>

    {{-- Links to the other static pages (US09). --}}
    <p>
        Want to know more? Read the <a href="{{ route('features') }}" class="underline">main features</a>,
        the <a href="{{ route('faq') }}" class="underline">FAQ</a>, or
        <a href="{{ route('contacts') }}" class="underline">contact us</a>.
    </p>

</div>
@endsection