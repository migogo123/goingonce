{{-- R604: Contact Us (US09). Public page with the contacts of the platform and how to ask for help. --}}

{{-- Use the common layout, so the page already has the header, the search bar, login/logout and the footer. --}}
@extends('layouts.app')

@section('title', 'Contact Us · GoingOnce')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8">

    <h1 class="text-3xl font-bold mb-8">Contact us</h1>

    {{-- Section: before writing. Most questions already have an answer in the FAQ. --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">Before you write</h2>
        <p>
            Many questions already have an answer in our <a href="{{ route('faq') }}" class="underline">FAQ</a>.
            To report a user or an auction, use the "Report" button on their page: it goes straight to our administrators.
        </p>
    </section>

    {{-- Section: support. mailto opens the user's email program with the address already written. --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">Support</h2>
        <p class="mb-2">
            For help with your account, your bids or a sale, write to:
            <a href="mailto:support@goingonce.pt" class="underline">support@goingonce.pt</a>
        </p>
        <p class="mb-2">Please tell us your username and, if it's about an auction, its title.</p>
        <p class="text-gray-500">We usually answer within 2 working days.</p>
    </section>

    {{-- Section: who we are. GoingOnce is a project of group lbaw2663. --}}
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-4">Who we are</h2>
        <p>
            GoingOnce was made by group lbaw2663 for the course
            Database and Web Applications Laboratory (LBAW 2026/27),
            at the Faculty of Engineering of the University of Porto (FEUP).
        </p>
    </section>

</div>
@endsection